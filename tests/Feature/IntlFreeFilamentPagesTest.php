<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\FeedConsumption;
use App\Models\Item;
use App\Models\Sale;
use App\Models\Shed;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Number;
use Tests\TestCase;

class IntlFreeFilamentPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_number_utility_formats_and_parses_all_supported_formats(): void
    {
        $this->assertSame('1,234.56', Number::format(1234.56, locale: 'en'));
        $this->assertSame('১,২৩৪.৫৬', Number::format(1234.56, locale: 'bn'));
        $this->assertSame("BDT\u{00A0}2,500.00", Number::currency(2500, 'BDT', 'en'));
        $this->assertSame('২,৫০০.০০৳', Number::currency(2500, 'BDT', 'bn'));
        $this->assertSame('25.5%', Number::percentage(25.5, 1, locale: 'en'));
        $this->assertSame('1.5 KB', Number::fileSize(1536, 1));
        $this->assertSame('1.5K', Number::abbreviate(1500, 1));
        $this->assertSame('1.5 thousand', Number::forHumans(1500, 1));
        $this->assertSame('1st', Number::ordinal(1, 'en'));
        $this->assertSame('forty-two', Number::spell(42, 'en'));
        $this->assertSame('third', Number::spellOrdinal(3, 'en'));
        $this->assertSame(1234, Number::parseInt('1,234'));
        $this->assertSame(1234.5, Number::parseFloat('1,234.5'));
        $this->assertSame(5, Number::clamp(10, 1, 5));
        $this->assertSame([[0, 4], [5, 9], [10, 10]], Number::pairs(10, 5));
        $this->assertSame(12.5, Number::trim(12.500));
        $this->assertSame(
            '১,০০০',
            Number::withLocale('bn', fn () => Number::format(1000))
        );
        $this->assertSame(
            "BDT\u{00A0}500.00",
            Number::withCurrency('BDT', fn () => Number::currency(500, locale: 'en'))
        );
    }

    public function test_populated_batches_and_numeric_tables_render_in_english_and_bangla_without_intl_failures(): void
    {
        $admin = User::where('email', 'admin@dairyfarm.test')->firstOrFail();
        $chickenType = AnimalType::where('name', 'Chicken')->firstOrFail();
        $cowType = AnimalType::where('name', 'Cow')->firstOrFail();
        $poultryShed = Shed::where('code', 'PH-01')->firstOrFail();
        $cowShed = Shed::where('code', 'SH-01')->firstOrFail();
        $cash = Account::where('type', 'cash')->firstOrFail();
        $kg = Unit::where('short_name', 'kg')->firstOrFail();

        $batches = [];
        for ($i = 1; $i <= 30; $i++) {
            $batches[] = Batch::create([
                'batch_no' => sprintf('BR-2026-%02d', $i),
                'name' => "Broiler Flock {$i}",
                'animal_type_id' => $chickenType->id,
                'batch_type' => 'broiler',
                'shed_id' => $poultryShed->id,
                'start_date' => $i === 1 ? '2026-12-10' : '2026-12-01',
                'initial_qty' => 100,
                'current_qty' => 95,
                'cost_per_unit' => 45,
                'total_cost' => 4500,
                'status' => Batch::STATUS_RUNNING,
            ]);
        }

        $animal = Animal::create([
            'tag_no' => 'COW-900',
            'name' => 'Rani',
            'animal_type_id' => $cowType->id,
            'shed_id' => $cowShed->id,
            'purchase_price' => 95000,
            'status' => Animal::STATUS_LACTATING,
        ]);

        $feed = Item::create([
            'name' => 'Layer Mash',
            'type' => 'feed',
            'unit_id' => $kg->id,
            'current_stock' => 250,
            'avg_cost' => 52.5,
        ]);

        FeedConsumption::create([
            'date' => '2026-12-10',
            'item_id' => $feed->id,
            'qty' => 12.5,
            'target_type' => Batch::class,
            'target_id' => $batches[0]->id,
        ]);

        $sale = Sale::create([
            'sale_date' => '2026-12-10',
            'sale_category' => 'poultry',
            'paid_amount' => 1500,
            'account_id' => $cash->id,
        ]);
        $sale->items()->create([
            'item_type' => 'batch',
            'sellable_id' => $batches[0]->id,
            'description' => 'Live Birds',
            'qty' => 10,
            'unit' => 'pcs',
            'unit_price' => 180,
        ]);
        $sale->syncEffects();

        $this->actingAs($admin);

        foreach (['en', 'bn'] as $locale) {
            $this->get("/admin/locale/{$locale}")->assertRedirect();

            $batchesResponse = $this->get('/admin/batches')->assertOk();
            $batchesResponse->assertSee('BR-2026-01');

            $this->get('/admin/batches/'.$batches[0]->id)->assertOk();
            $this->get('/admin/batches/'.$batches[0]->id.'/edit')->assertOk();
            $this->get('/admin/animals')->assertOk()->assertSee($animal->tag_no);
            $this->get('/admin/sales')->assertOk()->assertSee($sale->invoice_no);
            $this->get('/admin/accounts')->assertOk()->assertSee($cash->name);
            $this->get('/admin/feed-consumptions')->assertOk()->assertSee($feed->name);
            $this->get('/admin/stock-movements')->assertOk();
        }

        $this->get('/admin/locale/en')->assertRedirect();
    }
}
