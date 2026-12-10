<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // রোল: মালিক, ম্যানেজার, হিসাবরক্ষক, শ্রমিক
        foreach (['admin', 'manager', 'accountant', 'worker'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@dairyfarm.test'],
            ['name' => 'Farm Owner', 'password' => Hash::make('password')]
        );
        $admin->syncRoles(['admin']);

        $this->call(MasterDataSeeder::class);
    }
}
