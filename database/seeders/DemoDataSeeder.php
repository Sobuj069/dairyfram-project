<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalPurchase;
use App\Models\AnimalType;
use App\Models\Batch;
use App\Models\BatchDailyRecord;
use App\Models\Breed;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FarmSetting;
use App\Models\FeedConsumption;
use App\Models\Item;
use App\Models\MilkRecord;
use App\Models\Purchase;
use App\Models\SalaryPayment;
use App\Models\Sale;
use App\Models\Shed;
use App\Models\Supplier;
use App\Models\Treatment;
use App\Models\Unit;
use App\Models\Vaccination;
use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Animal::exists() || Batch::exists()) {
            return;
        }

        FarmSetting::current()->update([
            'farm_name' => 'Sobuj Agro & Dairy Farm',
            'tagline' => 'Fresh Milk, Poultry & Livestock',
            'phone' => '01700-000000',
            'address' => 'Gazipur, Dhaka',
            'default_milk_price' => 75.00,
            'default_egg_price' => 12.00,
        ]);

        $cash = Account::where('type', 'cash')->first();
        $bkash = Account::where('type', 'mobile_banking')->first();
        $cash?->update(['opening_balance' => 650000]);
        $bkash?->update(['opening_balance' => 100000]);
        $kg = Unit::where('short_name', 'kg')->first();
        $btl = Unit::where('short_name', 'btl')->first();

        $cowType = AnimalType::where('name', 'Cow')->first();
        $goatType = AnimalType::where('name', 'Goat')->first();
        $chickenType = AnimalType::where('name', 'Chicken')->first();
        $duckType = AnimalType::where('name', 'Duck')->first();

        $cowShed = Shed::where('code', 'SH-01')->first();
        $goatShed = Shed::where('code', 'SH-03')->first();
        $poultryShed = Shed::where('code', 'PH-01')->first();
        $duckShed = Shed::where('code', 'DH-01')->first();

        $animalSupplier = Supplier::firstOrCreate(['name' => 'Gabtoli Livestock Trader'], ['type' => 'animal', 'phone' => '01811-111111']);
        $feedSupplier = Supplier::firstOrCreate(['name' => 'Quality Feed Mill'], ['type' => 'feed', 'phone' => '01922-222222']);
        $milkCustomer = Customer::firstOrCreate(['name' => 'Sweet Corner Dairy Shop'], ['type' => 'milk_daily', 'phone' => '01733-333333']);
        $poultryCustomer = Customer::firstOrCreate(['name' => 'Karwan Bazar Poultry'], ['type' => 'wholesale', 'phone' => '01644-444444']);

        // 1. Purchase Cows, Goats & Broiler/Layer/Duck Batches
        $ap = AnimalPurchase::create([
            'supplier_id' => $animalSupplier->id,
            'purchase_date' => now()->subDays(25)->toDateString(),
            'transport_cost' => 5000,
            'other_cost' => 1000,
            'paid_amount' => 420000,
            'account_id' => $cash?->id,
            'notes' => 'Initial farm stock',
        ]);

        $friesian = Breed::where('name', 'Holstein Friesian')->first();
        $sahiwal = Breed::where('name', 'Sahiwal')->first();
        $blackBengal = Breed::where('name', 'Black Bengal')->first();
        $broilerBreed = Breed::where('name', 'Broiler')->first();
        $layerBreed = Breed::where('name', 'Layer')->first();
        $khakiBreed = Breed::where('name', 'Khaki Campbell')->first();

        $ap->items()->createMany([
            [
                'animal_type_id' => $cowType->id, 'breed_id' => $friesian?->id, 'shed_id' => $cowShed?->id,
                'tracking_mode' => 'individual', 'tag_no' => 'COW-001', 'name' => 'Lakshmi',
                'gender' => 'female', 'category' => 'cow', 'weight_kg' => 380, 'qty' => 1, 'unit_price' => 165000,
            ],
            [
                'animal_type_id' => $cowType->id, 'breed_id' => $sahiwal?->id, 'shed_id' => $cowShed?->id,
                'tracking_mode' => 'individual', 'tag_no' => 'COW-002', 'name' => 'Rani',
                'gender' => 'female', 'category' => 'cow', 'weight_kg' => 340, 'qty' => 1, 'unit_price' => 145000,
            ],
            [
                'animal_type_id' => $goatType->id, 'breed_id' => $blackBengal?->id, 'shed_id' => $goatShed?->id,
                'tracking_mode' => 'individual', 'tag_no' => 'GOAT-001', 'name' => 'Kajoli',
                'gender' => 'female', 'category' => 'doe', 'weight_kg' => 24, 'qty' => 1, 'unit_price' => 14000,
            ],
            [
                'animal_type_id' => $chickenType->id, 'breed_id' => $broilerBreed?->id, 'shed_id' => $poultryShed?->id,
                'tracking_mode' => 'batch', 'batch_no' => 'BR-01', 'batch_name' => 'Broiler Batch 01',
                'batch_type' => 'broiler', 'qty' => 500, 'unit_price' => 55,
            ],
            [
                'animal_type_id' => $chickenType->id, 'breed_id' => $layerBreed?->id, 'shed_id' => $poultryShed?->id,
                'tracking_mode' => 'batch', 'batch_no' => 'LY-01', 'batch_name' => 'Layer Batch 01',
                'batch_type' => 'layer', 'qty' => 300, 'unit_price' => 120,
            ],
            [
                'animal_type_id' => $duckType->id, 'breed_id' => $khakiBreed?->id, 'shed_id' => $duckShed?->id,
                'tracking_mode' => 'batch', 'batch_no' => 'DK-01', 'batch_name' => 'Khaki Duck Batch 01',
                'batch_type' => 'duck', 'qty' => 200, 'unit_price' => 70,
            ],
        ]);
        $ap->syncEffects();

        Animal::whereIn('tag_no', ['COW-001', 'COW-002'])->update(['status' => Animal::STATUS_LACTATING]);

        // 2. Feed & Medicine Inventory + Purchase
        $silage = Item::create(['name' => 'Napier Grass / Silage', 'type' => 'feed', 'unit_id' => $kg->id, 'reorder_level' => 200]);
        $danadar = Item::create(['name' => 'Dairy Concentrate Mix', 'type' => 'feed', 'unit_id' => $kg->id, 'reorder_level' => 100]);
        $broilerFeed = Item::create(['name' => 'Broiler Starter/Grower', 'type' => 'feed', 'unit_id' => $kg->id, 'reorder_level' => 150]);
        $antibiotic = Item::create(['name' => 'Oxytetracycline Vet', 'type' => 'medicine', 'unit_id' => $btl->id, 'reorder_level' => 3]);

        $feedPurchase = Purchase::create([
            'supplier_id' => $feedSupplier->id,
            'purchase_date' => now()->subDays(20)->toDateString(),
            'other_cost' => 1200,
            'paid_amount' => 85000,
            'account_id' => $cash?->id,
        ]);
        $feedPurchase->items()->createMany([
            ['item_id' => $silage->id, 'qty' => 2000, 'unit_price' => 8],
            ['item_id' => $danadar->id, 'qty' => 600, 'unit_price' => 52],
            ['item_id' => $broilerFeed->id, 'qty' => 700, 'unit_price' => 58],
            ['item_id' => $antibiotic->id, 'qty' => 10, 'unit_price' => 250],
        ]);
        $feedPurchase->syncEffects();

        // 3. Daily Feeding
        FeedConsumption::create([
            'date' => now()->subDays(10)->toDateString(),
            'item_id' => $danadar->id,
            'qty' => 120,
            'target_type' => Shed::class,
            'target_id' => $cowShed->id,
            'notes' => '10 days cow shed concentrate',
        ]);

        $broilerBatch = Batch::where('batch_no', 'BR-01')->first();
        $layerBatch = Batch::where('batch_no', 'LY-01')->first();

        FeedConsumption::create([
            'date' => now()->subDays(5)->toDateString(),
            'item_id' => $broilerFeed->id,
            'qty' => 450,
            'target_type' => Batch::class,
            'target_id' => $broilerBatch->id,
        ]);

        // 4. Health & Vaccines
        $fmd = Vaccine::create(['name' => 'FMD Vaccine', 'animal_type_id' => $cowType->id, 'interval_days' => 180, 'dosage' => '2 ml']);
        $cow1 = Animal::where('tag_no', 'COW-001')->first();
        $cow2 = Animal::where('tag_no', 'COW-002')->first();

        Vaccination::create([
            'vaccine_id' => $fmd->id,
            'target_type' => Animal::class,
            'target_id' => $cow1->id,
            'date' => now()->subDays(15)->toDateString(),
            'next_due_date' => now()->addDays(7)->toDateString(),
            'cost' => 350,
            'administered_by' => 'Dr. Rahim',
        ]);

        $tx = Treatment::create([
            'target_type' => Animal::class,
            'target_id' => $cow2->id,
            'date' => now()->subDays(2)->toDateString(),
            'disease' => 'Mild Fever',
            'doctor_name' => 'Dr. Rahim',
            'doctor_fee' => 500,
            'withdrawal_days' => 5,
            'status' => 'ongoing',
        ]);
        $tx->medicines()->create(['item_id' => $antibiotic->id, 'qty' => 1]);
        $tx->syncEffects();

        // 5. Milk & Egg Production (last 10 days)
        for ($d = 9; $d >= 0; $d--) {
            $date = now()->subDays($d)->toDateString();
            MilkRecord::create([
                'animal_id' => $cow1->id,
                'date' => $date,
                'morning_qty' => 9.5,
                'evening_qty' => 7.5,
                'estimated_rate' => 75,
            ]);
            MilkRecord::create([
                'animal_id' => $cow2->id,
                'date' => $date,
                'morning_qty' => 7.0,
                'evening_qty' => 5.5,
                'estimated_rate' => 75,
            ]);
            BatchDailyRecord::create([
                'batch_id' => $layerBatch->id,
                'date' => $date,
                'mortality' => $d === 6 ? 2 : 0,
                'feed_kg' => 33,
                'eggs_good' => 240,
                'eggs_broken' => 4,
            ]);
        }

        BatchDailyRecord::create([
            'batch_id' => $broilerBatch->id,
            'date' => now()->subDays(1)->toDateString(),
            'mortality' => 12,
            'feed_kg' => 450,
            'avg_weight_kg' => 1.65,
        ]);

        // 6. Sales
        $milkSale = Sale::create([
            'customer_id' => $milkCustomer->id,
            'sale_date' => now()->subDays(1)->toDateString(),
            'sale_category' => 'milk',
            'paid_amount' => 18000,
            'account_id' => $bkash?->id ?? $cash?->id,
        ]);
        $milkSale->items()->create([
            'item_type' => 'milk',
            'description' => 'Fresh Cow Milk (10 days)',
            'qty' => 280,
            'unit' => 'L',
            'unit_price' => 75,
        ]);
        $milkSale->syncEffects();

        $eggSale = Sale::create([
            'customer_id' => $poultryCustomer->id,
            'sale_date' => now()->toDateString(),
            'sale_category' => 'egg',
            'paid_amount' => 26400,
            'account_id' => $cash?->id,
        ]);
        $eggSale->items()->create([
            'item_type' => 'egg',
            'sellable_type' => Batch::class,
            'sellable_id' => $layerBatch->id,
            'description' => 'Layer Eggs (2200 pcs)',
            'qty' => 2200,
            'unit' => 'pcs',
            'unit_price' => 12,
        ]);
        $eggSale->syncEffects();

        // 7. Expenses & Staff
        $elecCat = ExpenseCategory::where('name', 'like', '%Electricity%')->first();
        Expense::create([
            'expense_category_id' => $elecCat->id,
            'date' => now()->subDays(3)->toDateString(),
            'title' => 'Monthly Electricity Bill',
            'amount' => 4500,
            'account_id' => $cash->id,
            'allocation_type' => 'farm_overhead',
        ]);

        $emp = Employee::create([
            'name' => 'Karim Mia',
            'phone' => '01755-555555',
            'designation' => 'Dairy Caretaker',
            'shed_id' => $cowShed->id,
            'join_date' => now()->subMonths(4)->toDateString(),
            'monthly_salary' => 15000,
        ]);

        SalaryPayment::create([
            'employee_id' => $emp->id,
            'month' => (int) now()->format('n'),
            'year' => (int) now()->format('Y'),
            'base_salary' => 15000,
            'payment_date' => now()->toDateString(),
            'account_id' => $cash->id,
        ]);
    }
}
