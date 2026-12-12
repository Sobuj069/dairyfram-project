<?php

namespace Tests\Feature;

use App\Filament\Pages\WorkerQuickEntry;
use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\Breed;
use App\Models\CostEntry;
use App\Models\Customer;
use App\Models\Farm;
use App\Models\FarmSetting;
use App\Models\FeedConsumption;
use App\Models\Item;
use App\Models\MilkDelivery;
use App\Models\MilkRecord;
use App\Models\QurbaniAnimal;
use App\Models\Sale;
use App\Models\Shed;
use App\Models\SmsLog;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Services\MonthlyMilkBillingService;
use App\Services\QrCodeService;
use App\Services\QurbaniService;
use App\Services\SmsService;
use App\Support\FarmContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class Section7ModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FarmContext::clearForced();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        FarmContext::clearForced();
        parent::tearDown();
    }

    public function test_mobile_pwa_assets_and_worker_quick_entry(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $swPath = public_path('sw.js');

        $this->assertFileExists($manifestPath);
        $this->assertFileExists($swPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertSame('/admin/worker-quick-entry', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);

        $worker = User::factory()->create(['is_active' => true]);
        $worker->assignRole('worker');
        $this->actingAs($worker);

        $response = $this->get('/admin/worker-quick-entry')->assertOk();
        $response->assertSee('manifest.webmanifest');
        $response->assertSee('serviceWorker');

        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $breed = Breed::where('animal_type_id', $cowType->id)->firstOrFail();
        $shed = Shed::firstOrFail();

        $cow = Animal::create([
            'tag_no' => 'COW-PWA-01',
            'name' => 'PWA Cow',
            'animal_type_id' => $cowType->id,
            'breed_id' => $breed->id,
            'gender' => 'female',
            'category' => 'cow',
            'shed_id' => $shed->id,
            'source' => 'purchase',
            'status' => Animal::STATUS_LACTATING,
        ]);

        $kgUnit = Unit::where('short_name', 'kg')->firstOrFail();
        $feed = Item::create([
            'name' => 'PWA Silage',
            'type' => Item::TYPE_FEED,
            'unit_id' => $kgUnit->id,
            'is_active' => true,
        ]);

        StockMovement::create([
            'item_id' => $feed->id,
            'date' => now()->toDateString(),
            'direction' => StockMovement::DIRECTION_IN,
            'qty' => 100,
            'unit_cost' => 20,
            'total_cost' => 2000,
        ]);
        $feed->update(['current_stock' => 100, 'avg_cost' => 20]);

        Livewire::test(WorkerQuickEntry::class)
            ->set('milkRows.0.morning_qty', 6.5)
            ->set('milkRows.0.evening_qty', 4.5)
            ->call('saveMilk')
            ->assertNotified();

        $milk = MilkRecord::where('animal_id', $cow->id)->first();
        $this->assertNotNull($milk);
        $this->assertSame(11.0, (float) $milk->total_qty);

        Livewire::test(WorkerQuickEntry::class)
            ->call('setTab', 'feed')
            ->set('feedTargetType', 'shed')
            ->set('feedTargetId', $shed->id)
            ->set('feedItemId', $feed->id)
            ->set('feedQty', 15)
            ->call('saveFeed')
            ->assertNotified();

        $this->assertSame(1, FeedConsumption::count());
        $this->assertSame(85.0, (float) $feed->fresh()->current_stock);
        $this->assertGreaterThan(0, CostEntry::where('cost_type', CostEntry::TYPE_FEED)->count());
    }

    public function test_qr_code_tags_scan_redirect_and_printable_cards(): void
    {
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $breed = Breed::where('animal_type_id', $cowType->id)->firstOrFail();
        $shed = Shed::firstOrFail();

        $cow = Animal::create([
            'tag_no' => 'COW-QR-101',
            'name' => 'QR Tagged Cow',
            'animal_type_id' => $cowType->id,
            'breed_id' => $breed->id,
            'gender' => 'female',
            'shed_id' => $shed->id,
            'source' => 'purchase',
            'status' => Animal::STATUS_ACTIVE,
        ]);

        $qrUri = app(QrCodeService::class)->animalQrDataUri($cow);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrUri);

        $worker = User::factory()->create(['is_active' => true]);
        $worker->assignRole('worker');
        $this->actingAs($worker);

        $this->get('/admin/qr/scan/COW-QR-101')
            ->assertRedirect("/admin/animals/{$cow->id}");

        $this->get("/admin/qr/animal/{$cow->id}")
            ->assertOk()
            ->assertSee('COW-QR-101')
            ->assertSee('data:image/svg+xml;base64,');

        $this->get('/admin/qr/sheet')
            ->assertOk()
            ->assertSee('COW-QR-101');
    }

    public function test_sms_notifications_on_milk_billing_and_webhook_gateway(): void
    {
        $settings = FarmSetting::current();
        $settings->update([
            'sms_enabled' => true,
            'sms_driver' => SmsService::DRIVER_LOG,
            'sms_send_on_milk_bill' => true,
            'sms_send_on_reminders' => true,
            'phone' => '01700000000',
        ]);

        $customer = Customer::create([
            'name' => 'Karim Buyer',
            'phone' => '01722000002',
            'type' => 'milk_daily',
            'is_active' => true,
        ]);

        MilkDelivery::create([
            'customer_id' => $customer->id,
            'date' => '2026-12-05',
            'morning_qty' => 4.0,
            'evening_qty' => 2.0,
            'rate_per_litre' => 85,
        ]);

        $sale = app(MonthlyMilkBillingService::class)->generateMonthlyBill($customer->id, 12, 2026);
        $this->assertNotNull($sale);

        $billSms = SmsLog::where('category', 'milk_bill')->latest('id')->first();
        $this->assertNotNull($billSms);
        $this->assertSame('01722000002', $billSms->recipient_phone);
        $this->assertSame(SmsLog::STATUS_LOGGED, $billSms->status);
        $this->assertStringContainsString($sale->invoice_no, $billSms->message);

        // Verify HTTP webhook dispatch when gateway URL is configured.
        Http::fake([
            'https://sms.example.test/send' => Http::response('QUEUED', 200),
        ]);

        $settings->update([
            'sms_driver' => SmsService::DRIVER_WEBHOOK,
            'sms_api_url' => 'https://sms.example.test/send',
            'sms_api_key' => 'secret-key',
            'sms_sender_id' => 'DairyFarm',
        ]);

        $sentLog = app(SmsService::class)->send('01799000001', 'Test Alert', 'manual', 'Owner');
        $this->assertSame(SmsLog::STATUS_SENT, $sentLog->status);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://sms.example.test/send'
            && $request['to'] === '01799000001'
            && $request['message'] === 'Test Alert');
    }

    public function test_multi_farm_isolation_and_user_restrictions(): void
    {
        $admin = User::where('email', 'admin@dairyfarm.test')->firstOrFail();
        $this->actingAs($admin);

        $farm1 = Farm::where('code', 'FARM-01')->firstOrFail();
        $farm2 = Farm::create([
            'name' => 'North Dairy Farm',
            'code' => 'FARM-02',
            'is_active' => true,
        ]);

        $this->get("/admin/farm-switch/{$farm2->id}")->assertRedirect();

        $shed2 = Shed::create([
            'name' => 'North Cow Shed',
            'code' => 'NSH-01',
            'capacity' => 25,
            'is_active' => true,
        ]);

        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $breed = Breed::where('animal_type_id', $cowType->id)->firstOrFail();

        $animal2 = Animal::create([
            'tag_no' => 'F2-COW-01',
            'name' => 'North Belle',
            'animal_type_id' => $cowType->id,
            'breed_id' => $breed->id,
            'gender' => 'female',
            'shed_id' => $shed2->id,
            'source' => 'purchase',
            'status' => Animal::STATUS_ACTIVE,
        ]);

        $this->assertSame($farm2->id, $shed2->farm_id);
        $this->assertSame($farm2->id, $animal2->farm_id);

        // Switching to Farm 1 isolates queries from Farm 2.
        $this->get("/admin/farm-switch/{$farm1->id}")->assertRedirect();
        $this->assertNull(Animal::where('tag_no', 'F2-COW-01')->first());

        // Switching back to All Farms shows both.
        $this->get('/admin/farm-switch/all')->assertRedirect();
        $this->assertNotNull(Animal::where('tag_no', 'F2-COW-01')->first());

        // Restricting a worker to Farm 2 isolates queries and blocks switching to Farm 1.
        $worker = User::factory()->create(['is_active' => true]);
        $worker->assignRole('worker');
        $worker->farms()->sync([$farm2->id]);

        $this->actingAs($worker);
        $this->assertSame(1, Animal::count());
        $this->get("/admin/farm-switch/{$farm1->id}")->assertForbidden();
    }

    public function test_qurbani_seasonal_booking_delivery_and_cancellation(): void
    {
        $account = Account::firstOrFail();
        $account->update(['opening_balance' => 0]);

        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $breed = Breed::where('animal_type_id', $cowType->id)->firstOrFail();
        $shed = Shed::firstOrFail();

        $bull = Animal::create([
            'tag_no' => 'QUR-01',
            'name' => 'Sultan',
            'animal_type_id' => $cowType->id,
            'breed_id' => $breed->id,
            'gender' => 'male',
            'category' => 'bull',
            'shed_id' => $shed->id,
            'source' => 'purchase',
            'purchase_price' => 90000,
            'status' => Animal::STATUS_ACTIVE,
        ]);

        $buyer = Customer::create([
            'name' => 'Haji Rahim',
            'phone' => '01811000001',
            'type' => 'retail',
            'is_active' => true,
        ]);

        $entry = QurbaniAnimal::create([
            'animal_id' => $bull->id,
            'season_year' => 2026,
            'teeth_count' => '4 Dant',
            'live_weight_kg' => 420,
            'asking_price' => 145000,
            'min_price' => 130000,
        ]);

        $service = app(QurbaniService::class);
        $booked = $service->book($entry, $buyer->id, 135000, 25000, $account->id);

        $this->assertSame(QurbaniAnimal::STATUS_BOOKED, $booked->status);
        $this->assertSame(25000.0, $account->fresh()->currentBalance());
        $this->assertSame(110000.0, $booked->dueAmount());
        $this->assertSame(45000.0, $booked->estimatedProfit());

        // Cancelling reverses the advance transaction cleanly.
        $cancelled = $service->cancelBooking($booked);
        $this->assertSame(QurbaniAnimal::STATUS_AVAILABLE, $cancelled->status);
        $this->assertSame(0.0, $account->fresh()->currentBalance());

        // Re-book and finalize delivery into official Sale invoice without double-counting.
        $rebooked = $service->book($cancelled, $buyer->id, 135000, 25000, $account->id);
        $sale = $service->deliverAndInvoice($rebooked, 110000, $account->id, '2026-12-20');

        $this->assertInstanceOf(Sale::class, $sale);
        $this->assertSame(135000.0, (float) $sale->total_amount);
        $this->assertSame(135000.0, (float) $sale->paid_amount);
        $this->assertSame('paid', $sale->payment_status);
        $this->assertSame(135000.0, $account->fresh()->currentBalance());
        $this->assertSame(Animal::STATUS_SOLD, $bull->fresh()->status);
        $this->assertSame(QurbaniAnimal::STATUS_SOLD, $entry->fresh()->status);
        $this->assertSame($sale->id, $entry->fresh()->sale_id);
    }

    public function test_rest_api_authentication_scoping_and_operations(): void
    {
        $this->getJson('/api/v1/animals')->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@dairyfarm.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@dairyfarm.test',
            'password' => 'password',
            'device_name' => 'android-worker',
        ])->assertOk();

        $token = $loginResponse->json('token');
        $this->assertNotEmpty($token);

        $farm1 = Farm::where('code', 'FARM-01')->firstOrFail();
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $breed = Breed::where('animal_type_id', $cowType->id)->firstOrFail();
        $shed = Shed::firstOrFail();

        $cow = Animal::create([
            'tag_no' => 'API-COW-01',
            'name' => 'API Cow',
            'farm_id' => $farm1->id,
            'animal_type_id' => $cowType->id,
            'breed_id' => $breed->id,
            'gender' => 'female',
            'shed_id' => $shed->id,
            'source' => 'purchase',
            'status' => Animal::STATUS_LACTATING,
        ]);

        $kgUnit = Unit::where('short_name', 'kg')->firstOrFail();
        $feed = Item::create([
            'farm_id' => $farm1->id,
            'name' => 'API Dana',
            'type' => Item::TYPE_FEED,
            'unit_id' => $kgUnit->id,
            'is_active' => true,
        ]);

        StockMovement::create([
            'farm_id' => $farm1->id,
            'item_id' => $feed->id,
            'date' => now()->toDateString(),
            'direction' => StockMovement::DIRECTION_IN,
            'qty' => 50,
            'unit_cost' => 40,
            'total_cost' => 2000,
        ]);
        $feed->update(['current_stock' => 50, 'avg_cost' => 40]);

        $headers = [
            'Authorization' => "Bearer {$token}",
            'X-Farm-Id' => (string) $farm1->id,
        ];

        $this->withHeaders($headers)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.living_animals', 1);

        $this->withHeaders($headers)
            ->getJson('/api/v1/animals/by-tag/API-COW-01')
            ->assertOk()
            ->assertJsonPath('data.tag_no', 'API-COW-01');

        $this->withHeaders($headers)
            ->postJson('/api/v1/milk-records', [
                'animal_id' => $cow->id,
                'date' => now()->toDateString(),
                'morning_qty' => 7.5,
                'evening_qty' => 5.5,
            ])
            ->assertCreated();

        $this->withHeaders($headers)
            ->postJson('/api/v1/feed-consumptions', [
                'date' => now()->toDateString(),
                'item_id' => $feed->id,
                'qty' => 10,
                'target_type' => 'animal',
                'target_id' => $cow->id,
            ])
            ->assertCreated();

        $this->assertSame(13.0, (float) MilkRecord::where('animal_id', $cow->id)->firstOrFail()->total_qty);
        $this->assertSame(40.0, (float) $feed->fresh()->current_stock);

        // Worker API tokens cannot access finance endpoints.
        $worker = User::factory()->create(['is_active' => true]);
        $worker->assignRole('worker');
        $workerToken = $worker->createApiToken('worker-phone')['plainTextToken'];

        $this->withToken($workerToken)
            ->getJson('/api/v1/qurbani-animals')
            ->assertForbidden();

        // Logout revokes token.
        $this->withHeaders($headers)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withHeaders($headers)->getJson('/api/v1/me')->assertUnauthorized();
    }
}
