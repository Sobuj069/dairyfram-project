<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AnimalType;
use App\Models\Breed;
use App\Models\ExpenseCategory;
use App\Models\Shed;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Cow', 'name_bn' => 'গরু', 'tracking_mode' => 'individual', 'gestation_days' => 283, 'produces_milk' => true, 'produces_eggs' => false,
                'breeds' => ['Local (Deshi)', 'Holstein Friesian', 'Sahiwal', 'Red Chittagong', 'Jersey', 'Brahman', 'Pabna']],
            ['name' => 'Goat', 'name_bn' => 'ছাগল', 'tracking_mode' => 'individual', 'gestation_days' => 150, 'produces_milk' => true, 'produces_eggs' => false,
                'breeds' => ['Black Bengal', 'Jamunapari', 'Boer', 'Beetal']],
            ['name' => 'Chicken', 'name_bn' => 'মুরগি', 'tracking_mode' => 'batch', 'gestation_days' => null, 'produces_milk' => false, 'produces_eggs' => true,
                'breeds' => ['Broiler', 'Layer', 'Sonali', 'Deshi']],
            ['name' => 'Duck', 'name_bn' => 'হাঁস', 'tracking_mode' => 'batch', 'gestation_days' => null, 'produces_milk' => false, 'produces_eggs' => true,
                'breeds' => ['Khaki Campbell', 'Jinding', 'Pekin', 'Deshi']],
        ];

        foreach ($types as $data) {
            $breeds = $data['breeds'];
            unset($data['breeds']);

            $type = AnimalType::updateOrCreate(['name' => $data['name']], $data);

            foreach ($breeds as $breed) {
                Breed::firstOrCreate(['animal_type_id' => $type->id, 'name' => $breed]);
            }
        }

        $sheds = [
            ['code' => 'SH-01', 'name' => 'Cow Shed 1 (গাভী)', 'type' => 'Cow', 'capacity' => 20],
            ['code' => 'SH-02', 'name' => 'Calf Shed (বাছুর)', 'type' => 'Cow', 'capacity' => 15],
            ['code' => 'SH-03', 'name' => 'Goat Shed (ছাগল)', 'type' => 'Goat', 'capacity' => 30],
            ['code' => 'PH-01', 'name' => 'Poultry House 1 (মুরগি)', 'type' => 'Chicken', 'capacity' => 1000],
            ['code' => 'DH-01', 'name' => 'Duck House 1 (হাঁস)', 'type' => 'Duck', 'capacity' => 500],
        ];

        foreach ($sheds as $shed) {
            Shed::firstOrCreate(['code' => $shed['code']], [
                'name' => $shed['name'],
                'animal_type_id' => AnimalType::where('name', $shed['type'])->value('id'),
                'capacity' => $shed['capacity'],
            ]);
        }

        $units = [
            ['Kilogram', 'kg'], ['Gram', 'g'], ['Litre', 'L'], ['Millilitre', 'ml'],
            ['Piece', 'pcs'], ['Bag', 'bag'], ['Dozen', 'dz'], ['Hali (4 pcs)', 'hali'],
            ['Tray (30 pcs)', 'tray'], ['Bottle', 'btl'], ['Dose', 'dose'], ['Maund (40 kg)', 'mon'],
        ];

        foreach ($units as [$name, $short]) {
            Unit::firstOrCreate(['name' => $name], ['short_name' => $short]);
        }

        $categories = [
            'Labour (শ্রমিক)', 'Electricity (বিদ্যুৎ)', 'Water (পানি)', 'Rent (ভাড়া)',
            'Transport (পরিবহন)', 'Veterinary Fee (ডাক্তার)', 'Repair & Maintenance (মেরামত)',
            'Fuel (জ্বালানি)', 'Office & Misc (অন্যান্য)',
        ];

        foreach ($categories as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name]);
        }

        Account::firstOrCreate(['name' => 'Cash in Hand'], ['type' => 'cash']);
        Account::firstOrCreate(['name' => 'bKash'], ['type' => 'mobile_banking']);
    }
}
