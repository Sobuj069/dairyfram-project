<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalPurchase;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\BatchDailyRecord;
use App\Models\Birth;
use App\Models\BreedingRecord;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FeedConsumption;
use App\Models\FeedFormula;
use App\Models\FeedMixLog;
use App\Models\Item;
use App\Models\MilkRecord;
use App\Models\Payment;
use App\Models\PregnancyCheck;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Shed;
use App\Models\Supplier;
use App\Models\Treatment;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_animal_purchase_creates_animals_and_batches_with_allocated_costs(): void
    {
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $chickenType = AnimalType::where('name', 'Chicken')->firstOrFail();
        $cowShed = Shed::where('code', 'SH-01')->firstOrFail();
        $poultryShed = Shed::where('code', 'PH-01')->firstOrFail();
        $cash = Account::where('type', 'cash')->firstOrFail();

        $ap = AnimalPurchase::create([
            'purchase_date' => '2026-12-01',
            'transport_cost' => 1000,
            'other_cost' => 0,
            'paid_amount' => 111000,
            'account_id' => $cash->id,
        ]);

        $ap->items()->createMany([
            [
                'animal_type_id' => $cowType->id,
                'shed_id' => $cowShed->id,
                'tracking_mode' => 'individual',
                'tag_no' => 'COW-T1',
                'name' => 'Goru-1',
                'gender' => 'female',
                'category' => 'cow',
                'qty' => 1,
                'unit_price' => 100000,
            ],
            [
                'animal_type_id' => $chickenType->id,
                'shed_id' => $poultryShed->id,
                'tracking_mode' => 'batch',
                'batch_no' => 'BR-T1',
                'batch_name' => 'Broiler T1',
                'batch_type' => 'broiler',
                'qty' => 200,
                'unit_price' => 50,
            ],
        ]);
        $ap->syncEffects();

        $cow = Animal::where('tag_no', 'COW-T1')->firstOrFail();
        $batch = Batch::where('batch_no', 'BR-T1')->firstOrFail();

        // Subtotal 110,000 + 1,000 transport -> cow gets 100,000 + (100/110)*1000 = 100,909.09
        $this->assertEquals(100909.09, $cow->totalCost());
        $this->assertEquals(200, $batch->current_qty);
        $this->assertEquals(-111000.00, $cash->currentBalance());
    }

    public function test_weighted_average_inventory_feed_mix_and_shed_allocation(): void
    {
        $kg = Unit::where('short_name', 'kg')->firstOrFail();
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $cowShed = Shed::where('code', 'SH-01')->firstOrFail();
        $cash = Account::where('type', 'cash')->firstOrFail();

        $cowA = Animal::create(['tag_no' => 'C-A', 'animal_type_id' => $cowType->id, 'shed_id' => $cowShed->id, 'status' => 'lactating']);
        $cowB = Animal::create(['tag_no' => 'C-B', 'animal_type_id' => $cowType->id, 'shed_id' => $cowShed->id, 'status' => 'lactating']);

        $bhushi = Item::create(['name' => 'Wheat Bran', 'type' => 'feed', 'unit_id' => $kg->id]);
        $khol = Item::create(['name' => 'Mustard Cake', 'type' => 'feed', 'unit_id' => $kg->id]);
        $mixItem = Item::create(['name' => 'Cow Mix', 'type' => 'feed', 'unit_id' => $kg->id]);

        $p1 = Purchase::create(['purchase_date' => '2026-12-01', 'paid_amount' => 10000, 'account_id' => $cash->id]);
        $p1->items()->createMany([
            ['item_id' => $bhushi->id, 'qty' => 100, 'unit_price' => 40],
            ['item_id' => $khol->id, 'qty' => 100, 'unit_price' => 60],
        ]);
        $p1->syncEffects();

        $p2 = Purchase::create(['purchase_date' => '2026-12-02', 'paid_amount' => 6000, 'account_id' => $cash->id]);
        $p2->items()->create(['item_id' => $bhushi->id, 'qty' => 100, 'unit_price' => 60]);
        $p2->syncEffects();

        $bhushi->refresh();
        // (100*40 + 100*60) / 200 = 50
        $this->assertEquals(200.0, (float) $bhushi->current_stock);
        $this->assertEquals(50.0, (float) $bhushi->avg_cost);

        $formula = FeedFormula::create(['name' => 'Dairy Ration', 'output_item_id' => $mixItem->id, 'animal_type_id' => $cowType->id]);
        $formula->items()->createMany([
            ['item_id' => $bhushi->id, 'percentage' => 60],
            ['item_id' => $khol->id, 'percentage' => 40],
        ]);

        FeedMixLog::create(['feed_formula_id' => $formula->id, 'date' => '2026-12-03', 'total_qty' => 100]);

        $bhushi->refresh();
        $khol->refresh();
        $mixItem->refresh();

        $this->assertEquals(140.0, (float) $bhushi->current_stock);
        $this->assertEquals(60.0, (float) $khol->current_stock);
        $this->assertEquals(100.0, (float) $mixItem->current_stock);
        // Mix cost: 60*50 + 40*60 = 3000 + 2400 = 5400 -> 54/kg
        $this->assertEquals(54.0, (float) $mixItem->avg_cost);

        FeedConsumption::create([
            'date' => '2026-12-04',
            'item_id' => $mixItem->id,
            'qty' => 20, // 20 * 54 = 1080 split equally -> 540 each
            'target_type' => Shed::class,
            'target_id' => $cowShed->id,
        ]);

        $mixItem->refresh();
        $this->assertEquals(80.0, (float) $mixItem->current_stock);
        $this->assertEquals(540.0, $cowA->totalCost());
        $this->assertEquals(540.0, $cowB->totalCost());
    }

    public function test_breeding_pregnancy_birth_and_treatment_flow(): void
    {
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $btl = Unit::where('short_name', 'btl')->firstOrFail();
        $mother = Animal::create(['tag_no' => 'MOM-1', 'animal_type_id' => $cowType->id, 'gender' => 'female', 'status' => 'active']);
        $med = Item::create(['name' => 'Vet Med', 'type' => 'medicine', 'unit_id' => $btl->id]);

        $p = Purchase::create(['purchase_date' => '2026-12-01']);
        $p->items()->create(['item_id' => $med->id, 'qty' => 5, 'unit_price' => 200]);
        $p->syncEffects();

        $tx = Treatment::create([
            'target_type' => Animal::class,
            'target_id' => $mother->id,
            'date' => '2026-12-02',
            'disease' => 'Mastitis',
            'doctor_fee' => 300,
            'withdrawal_days' => 5,
        ]);
        $tx->medicines()->create(['item_id' => $med->id, 'qty' => 2]);
        $tx->syncEffects();

        $med->refresh();
        $tx->refresh();
        $this->assertEquals(3.0, (float) $med->current_stock);
        $this->assertEquals(700.0, (float) $tx->total_cost);
        $this->assertSame('2026-12-07', $tx->withdrawal_until->toDateString());

        $breeding = BreedingRecord::create([
            'animal_id' => $mother->id,
            'date' => '2026-03-01',
            'method' => 'ai',
            'cost' => 500,
        ]);

        PregnancyCheck::create([
            'breeding_record_id' => $breeding->id,
            'animal_id' => $mother->id,
            'check_date' => '2026-05-01',
            'result' => 'pregnant',
        ]);

        $mother->refresh();
        $this->assertSame(Animal::STATUS_PREGNANT, $mother->status);

        $birth = Birth::create([
            'breeding_record_id' => $breeding->id,
            'mother_id' => $mother->id,
            'birth_date' => '2026-12-08',
            'calf_tag_no' => 'CALF-99',
            'calf_gender' => 'female',
            'birth_weight_kg' => 28,
            'status' => 'alive',
        ]);

        $mother->refresh();
        $this->assertSame(Animal::STATUS_LACTATING, $mother->status);
        $this->assertNotNull($birth->child_animal_id);
        $this->assertDatabaseHas('animals', ['tag_no' => 'CALF-99', 'mother_id' => $mother->id, 'source' => 'birth']);
    }

    public function test_sales_payments_batch_mortality_expense_and_reports(): void
    {
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $chickenType = AnimalType::where('name', 'Chicken')->firstOrFail();
        $cash = Account::where('type', 'cash')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Test Sup', 'opening_balance' => 1000]);
        $customer = Customer::create(['name' => 'Test Cust', 'opening_balance' => 500]);

        $cow = Animal::create([
            'tag_no' => 'COW-R1',
            'animal_type_id' => $cowType->id,
            'purchase_price' => 80000,
            'status' => 'lactating',
        ]);

        MilkRecord::create([
            'animal_id' => $cow->id,
            'date' => '2026-12-05',
            'morning_qty' => 10,
            'evening_qty' => 10,
            'estimated_rate' => 70,
        ]);

        $batch = Batch::create([
            'batch_no' => 'BR-R1',
            'name' => 'Broiler R1',
            'animal_type_id' => $chickenType->id,
            'batch_type' => 'broiler',
            'start_date' => '2026-11-15',
            'initial_qty' => 100,
            'current_qty' => 100,
            'total_cost' => 5000,
        ]);

        BatchDailyRecord::create([
            'batch_id' => $batch->id,
            'date' => '2026-12-01',
            'mortality' => 5,
            'feed_kg' => 190,
            'avg_weight_kg' => 1.0,
        ]);

        $batch->refresh();
        $this->assertEquals(95, $batch->current_qty);
        $this->assertEquals(5.0, $batch->mortalityRate());
        $this->assertEquals(2.0, $batch->fcr());

        // Sell 50 birds + the cow on partial payment
        $sale = Sale::create([
            'customer_id' => $customer->id,
            'sale_date' => '2026-12-09',
            'sale_category' => 'mixed',
            'paid_amount' => 50000,
            'account_id' => $cash->id,
        ]);
        $sale->items()->createMany([
            ['item_type' => 'animal', 'sellable_id' => $cow->id, 'description' => 'Cow COW-R1', 'qty' => 1, 'unit' => 'pcs', 'unit_price' => 110000],
            ['item_type' => 'batch', 'sellable_id' => $batch->id, 'description' => '50 Broilers', 'qty' => 50, 'unit' => 'pcs', 'unit_price' => 200],
        ]);
        $sale->syncEffects();

        $cow->refresh();
        $batch->refresh();
        $sale->refresh();
        $this->assertSame(Animal::STATUS_SOLD, $cow->status);
        $this->assertEquals(45, $batch->current_qty);
        $this->assertEquals(120000.0, (float) $sale->total_amount);
        $this->assertSame('partial', $sale->payment_status);
        // Receivable = 500 opening + 70,000 due = 70,500
        $this->assertEquals(70500.0, $customer->currentReceivable());

        // Record remaining 70,000 invoice payment
        Payment::create([
            'party_type' => 'customer',
            'party_id' => $customer->id,
            'reference_type' => Sale::class,
            'reference_id' => $sale->id,
            'account_id' => $cash->id,
            'date' => '2026-12-10',
            'amount' => 70000,
        ]);

        $sale->refresh();
        $this->assertSame('paid', $sale->payment_status);
        $this->assertEquals(500.0, $customer->currentReceivable());
        $this->assertEquals(1000.0, $supplier->currentPayable());

        // Add farm overhead expense
        $cat = ExpenseCategory::firstOrFail();
        Expense::create([
            'expense_category_id' => $cat->id,
            'date' => '2026-12-09',
            'title' => 'Power Bill',
            'amount' => 900,
            'account_id' => $cash->id,
            'allocation_type' => 'farm_overhead',
        ]);

        // Reports & PDF
        $reports = app(ReportService::class);
        $animalPl = $reports->animalProfitLoss()->firstWhere('tag_no', 'COW-R1');
        $this->assertEquals(1400.0, $animalPl['milk_income']);
        $this->assertEquals(110000.0, $animalPl['sale_income']);
        $this->assertEquals(80000.0, $animalPl['total_cost']);
        $this->assertEquals(31400.0, $animalPl['net_profit']);

        $batchPl = $reports->batchProfitLoss()->firstWhere('batch_no', 'BR-R1');
        $this->assertEquals(10000.0, $batchPl['sale_income']);
        $this->assertEquals(5900.0, $batchPl['total_cost']); // 5000 chicks + 900 overhead (cow already sold)
        $this->assertEquals(4100.0, $batchPl['net_profit']);

        $admin = User::where('email', 'admin@dairyfarm.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('sales.invoice', $sale))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
