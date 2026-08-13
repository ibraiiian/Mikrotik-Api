<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Admin User Seeder
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Administrator WiFi Absensi',
                'email'    => 'admin@example.com',
                'password' => Hash::make('password'),
            ]
        );

        // 2. Run Settings & Pegawai Seeders
        $this->call([
            SettingSeeder::class,
            PegawaiSeeder::class,
        ]);
    }
}
