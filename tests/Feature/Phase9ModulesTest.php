<?php

namespace Tests\Feature;

use App\Filament\Pages\AnimalProfitLossReport;
use App\Filament\Pages\BatchProfitLossReport;
use App\Filament\Pages\DetailedFarmReports;
use App\Filament\Pages\FinancialSummaryReport;
use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\AnimalWeight;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Breed;
use App\Models\CapitalEntry;
use App\Models\Customer;
use App\Models\Death;
use App\Models\EggRecord;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\MilkDelivery;
use App\Models\MilkRecord;
use App\Models\SalaryPayment;
use App\Models\SalarySheet;
use App\Models\Shed;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Vaccine;
use App\Services\DatabaseBackupService;
use App\Services\MonthlyMilkBillingService;
use App\Services\ReportService;
use App\Services\SalarySheetService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class Phase9ModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_daily_milk_deliveries_and_monthly_billing_workflow(): void
    {
        $customer = Customer::create([
            'name' => 'Rahim Milk Buyer',
            'phone' => '01711000001',
            'type' => 'milk_daily',
            'is_active' => true,
        ]);

        MilkDelivery::create([
            'customer_id' => $customer->id,
            'date' => '2026-12-01',
            'morning_qty' => 2.5,
            'evening_qty' => 1.5,
            'rate_per_litre' => 90,
        ]);

        MilkDelivery::create([
            'customer_id' => $customer->id,
            'date' => '2026-12-02',
            'morning_qty' => 3.0,
            'evening_qty' => 2.0,
            'rate_per_litre' => 90,
        ]);

        $billing = app(MonthlyMilkBillingService::class);
        $summary = $billing->unbilledSummary(12, 2026);

        $this->assertCount(1, $summary);
        $this->assertSame(9.0, $summary->first()['total_qty']);
        $this->assertSame(810.0, $summary->first()['total_amount']);

        $sale = $billing->generateMonthlyBill($customer->id, 12, 2026);

        $this->assertNotNull($sale);
        $this->assertSame(810.0, (float) $sale->total_amount);
        $this->assertSame(0, MilkDelivery::query()->whereNull('sale_id')->count());
        $this->assertSame(810.0, $customer->fresh()->currentReceivable());

        // Rerunning bulk billing does not create duplicate invoices.
        $this->assertSame(0, $billing->generateAllMonthlyBills(12, 2026));
    }

    public function test_employee_advances_salary_sheet_and_fifo_recovery(): void
    {
        $account = Account::first();
        $account->update(['opening_balance' => 50000]);

        $employee = Employee::create([
            'name' => 'Karim Attendant',
            'designation' => 'Caretaker',
            'monthly_salary' => 15000,
            'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-12-02',
            'status' => 'absent',
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-12-03',
            'status' => 'half_day',
        ]);

        $advanceOne = EmployeeAdvance::create([
            'employee_id' => $employee->id,
            'account_id' => $account->id,
            'date' => '2026-12-01',
            'amount' => 1000,
        ]);

        $advanceTwo = EmployeeAdvance::create([
            'employee_id' => $employee->id,
            'account_id' => $account->id,
            'date' => '2026-12-05',
            'amount' => 2000,
        ]);

        $this->assertSame(47000.0, $account->fresh()->currentBalance());
        $this->assertSame(3000.0, $employee->openAdvanceBalance());

        $service = app(SalarySheetService::class);
        $sheet = $service->generateDraft(12, 2026);
        $item = $sheet->items->firstWhere('employee_id', $employee->id);

        $this->assertNotNull($item);
        $this->assertSame(750.0, (float) $item->deduction);
        $this->assertSame(3000.0, (float) $item->advance_deduction);

        // Partial recovery across two advances: 1000 settles first, 500 partially settles second.
        $item->update(['advance_deduction' => 1500]);
        $paidCount = $service->paySheet($sheet->fresh(), $account->id, '2026-12-31');

        $this->assertSame(1, $paidCount);
        $this->assertSame(SalarySheet::STATUS_PAID, $sheet->fresh()->status);

        $payment = SalaryPayment::query()
            ->where('employee_id', $employee->id)
            ->where('month', 12)
            ->where('year', 2026)
            ->first();

        $this->assertNotNull($payment);
        $this->assertSame(12750.0, (float) $payment->net_paid);
        $this->assertSame(34250.0, $account->fresh()->currentBalance());
        $this->assertSame(EmployeeAdvance::STATUS_SETTLED, $advanceOne->fresh()->status);
        $this->assertSame(EmployeeAdvance::STATUS_PARTIAL, $advanceTwo->fresh()->status);
        $this->assertSame(500.0, (float) $advanceTwo->fresh()->recovered_amount);
        $this->assertSame(1500.0, $employee->openAdvanceBalance());

        // Deleting payment reverses advance recovery.
        $payment->delete();

        $this->assertSame(EmployeeAdvance::STATUS_OPEN, $advanceOne->fresh()->status);
        $this->assertSame(3000.0, $employee->openAdvanceBalance());
    }

    public function test_capital_entries_and_loans_sync_with_ledger_and_balances(): void
    {
        $account = Account::first();

        CapitalEntry::create([
            'account_id' => $account->id,
            'date' => '2026-12-01',
            'type' => CapitalEntry::TYPE_INVESTMENT,
            'amount' => 100000,
            'partner_name' => 'Owner',
        ]);

        CapitalEntry::create([
            'account_id' => $account->id,
            'date' => '2026-12-02',
            'type' => CapitalEntry::TYPE_WITHDRAWAL,
            'amount' => 20000,
            'partner_name' => 'Owner',
        ]);

        $this->assertSame(80000.0, $account->fresh()->currentBalance());

        $loan = Loan::create([
            'lender_name' => 'Krishi Bank',
            'account_id' => $account->id,
            'loan_date' => '2026-12-03',
            'principal_amount' => 50000,
            'interest_rate' => 9.0,
        ]);

        $this->assertSame(130000.0, $account->fresh()->currentBalance());
        $this->assertSame(50000.0, $loan->fresh()->remainingPrincipal());

        LoanPayment::create([
            'loan_id' => $loan->id,
            'account_id' => $account->id,
            'payment_date' => '2026-12-10',
            'principal_paid' => 30000,
            'interest_paid' => 2000,
        ]);

        $secondPayment = LoanPayment::create([
            'loan_id' => $loan->id,
            'account_id' => $account->id,
            'payment_date' => '2026-12-20',
            'principal_paid' => 20000,
            'interest_paid' => 1000,
        ]);

        $this->assertSame(77000.0, $account->fresh()->currentBalance());
        $this->assertSame(Loan::STATUS_CLOSED, $loan->fresh()->status);
        $this->assertSame(0.0, $loan->fresh()->remainingPrincipal());

        $secondPayment->delete();

        $this->assertSame(Loan::STATUS_ACTIVE, $loan->fresh()->status);
        $this->assertSame(20000.0, $loan->fresh()->remainingPrincipal());
    }

    public function test_activity_log_records_model_changes_and_excludes_sensitive_user_fields(): void
    {
        $admin = User::where('email', 'admin@dairyfarm.test')->firstOrFail();
        $this->actingAs($admin);

        $account = Account::first();
        $capital = CapitalEntry::create([
            'account_id' => $account->id,
            'date' => '2026-12-01',
            'type' => CapitalEntry::TYPE_INVESTMENT,
            'amount' => 25000,
            'partner_name' => 'Test Partner',
        ]);

        $capitalActivity = Activity::query()
            ->where('subject_type', CapitalEntry::class)
            ->where('subject_id', $capital->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($capitalActivity);
        $this->assertSame('farm', $capitalActivity->log_name);
        $this->assertSame('created', $capitalActivity->event);

        $user = User::factory()->create(['is_active' => true]);
        $user->update([
            'name' => 'Updated Manager',
            'password' => Hash::make('new-secret-pass'),
        ]);

        $userActivity = Activity::query()
            ->where('subject_type', User::class)
            ->where('subject_id', $user->id)
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($userActivity);
        $props = $userActivity->properties->toArray();
        $this->assertSame('Updated Manager', $props['attributes']['name'] ?? null);
        $this->assertArrayNotHasKey('password', $props['attributes'] ?? []);
        $this->assertArrayNotHasKey('password', $props['old'] ?? []);
    }

    public function test_database_backup_command_and_daily_reminder_notifications(): void
    {
        $service = app(DatabaseBackupService::class);
        $beforeFiles = $service->listBackups()->pluck('filename')->all();

        try {
            $this->artisan('farm:backup', ['--keep' => 20])->assertSuccessful();

            $after = $service->listBackups();
            $created = $after->whereNotIn('filename', $beforeFiles)->first();

            $this->assertNotNull($created);
            $this->assertGreaterThan(0, $created['size']);
        } finally {
            foreach ($service->listBackups() as $backup) {
                if (! in_array($backup['filename'], $beforeFiles, true)) {
                    $service->deleteBackup($backup['filename']);
                }
            }
        }

        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $breed = Breed::where('animal_type_id', $cowType->id)->firstOrFail();
        $shed = Shed::firstOrFail();

        $cow = Animal::create([
            'tag_no' => 'C-REM-01',
            'name' => 'Reminder Cow',
            'animal_type_id' => $cowType->id,
            'breed_id' => $breed->id,
            'gender' => 'female',
            'shed_id' => $shed->id,
            'source' => 'purchase',
            'status' => Animal::STATUS_ACTIVE,
        ]);

        $vaccine = Vaccine::create([
            'name' => 'FMD Test Vaccine',
            'animal_type_id' => $cowType->id,
            'interval_days' => 180,
        ]);

        Vaccination::create([
            'vaccine_id' => $vaccine->id,
            'target_type' => Animal::class,
            'target_id' => $cow->id,
            'date' => now()->subDays(10)->toDateString(),
            'next_due_date' => now()->addDays(2)->toDateString(),
            'cost' => 150,
        ]);

        $admin = User::where('email', 'admin@dairyfarm.test')->firstOrFail();
        $this->assertSame(0, $admin->notifications()->count());

        $this->artisan('farm:send-reminders', ['--force' => true])->assertSuccessful();

        $this->assertGreaterThan(0, $admin->fresh()->notifications()->count());
        $this->artisan('schedule:list')->assertSuccessful();
    }

    public function test_detailed_reports_and_xlsx_exports(): void
    {
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $cowBreed = Breed::where('animal_type_id', $cowType->id)->firstOrFail();
        $chickenType = AnimalType::where('name', 'Chicken')->firstOrFail();
        $chickenBreed = Breed::where('animal_type_id', $chickenType->id)->firstOrFail();
        $shed = Shed::firstOrFail();

        $cow = Animal::create([
            'tag_no' => 'C-RPT-01',
            'name' => 'Report Cow',
            'animal_type_id' => $cowType->id,
            'breed_id' => $cowBreed->id,
            'gender' => 'female',
            'shed_id' => $shed->id,
            'source' => 'birth',
            'birth_date' => now()->subDays(20)->toDateString(),
            'initial_weight_kg' => 30.0,
            'status' => Animal::STATUS_LACTATING,
        ]);

        AnimalWeight::create([
            'animal_id' => $cow->id,
            'date' => now()->toDateString(),
            'weight_kg' => 50.0,
        ]);

        MilkRecord::create([
            'animal_id' => $cow->id,
            'date' => now()->toDateString(),
            'morning_qty' => 8.5,
            'evening_qty' => 6.5,
            'fat_percent' => 4.2,
            'estimated_rate' => 80,
        ]);

        $batch = Batch::create([
            'batch_no' => 'B-RPT-01',
            'name' => 'Report Layer Flock',
            'animal_type_id' => $chickenType->id,
            'breed_id' => $chickenBreed->id,
            'batch_type' => 'layer',
            'shed_id' => $shed->id,
            'start_date' => now()->subDays(30)->toDateString(),
            'initial_qty' => 100,
            'current_qty' => 100,
            'cost_per_unit' => 50,
            'total_cost' => 5000,
            'status' => Batch::STATUS_RUNNING,
        ]);

        EggRecord::create([
            'batch_id' => $batch->id,
            'date' => now()->toDateString(),
            'good_qty' => 85,
            'broken_qty' => 5,
            'estimated_rate' => 12,
        ]);

        Death::create([
            'target_type' => Batch::class,
            'target_id' => $batch->id,
            'date' => now()->toDateString(),
            'qty' => 2,
            'cause' => 'Heat stress',
        ]);

        $reports = app(ReportService::class);
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();

        $milk = $reports->milkYieldRanking($from, $to);
        $eggs = $reports->eggLayingReport($from, $to);
        $growth = $reports->weightGrowthReport();
        $costMort = $reports->costAndMortalityReport($from, $to);

        $this->assertSame(15.0, $milk->firstWhere('tag_no', 'C-RPT-01')['total_qty']);
        $this->assertSame(85, $eggs->firstWhere('batch_no', 'B-RPT-01')['good_qty']);
        $this->assertSame(20.0, $growth->firstWhere('tag_no', 'C-RPT-01')['total_gain']);
        $this->assertSame(1.0, $growth->firstWhere('tag_no', 'C-RPT-01')['adg_kg']);
        $this->assertSame(2, $costMort['totalMortalityQty']);

        $pages = [
            new DetailedFarmReports,
            new AnimalProfitLossReport,
            new BatchProfitLossReport,
            new FinancialSummaryReport,
        ];

        foreach ($pages as $page) {
            if (method_exists($page, 'mount')) {
                $page->mount();
            }
            $response = $page->exportXlsx();

            $this->assertInstanceOf(BinaryFileResponse::class, $response);
            $filePath = $response->getFile()->getPathname();
            $this->assertFileExists($filePath);
            $header = file_get_contents($filePath, false, null, 0, 2);
            $this->assertSame('PK', $header);
            @unlink($filePath);
        }
    }
}
