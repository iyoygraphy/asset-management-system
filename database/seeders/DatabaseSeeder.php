<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DemoDataSeeder::seedCoreDefaults();

        $admin = User::firstOrCreate(
            ['email' => 'admin@company.co.id'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Admin12345!'),
            ]
        );
        $admin->assignRole('Super Admin');

        DemoDataSeeder::seedDemoRecords($admin);
    }
}
