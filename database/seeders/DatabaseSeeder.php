<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            JurusanSeeder::class,
        ]);

        // Buat admin utama
        $admin = User::create([
            'name' => 'Admin BKK',
            'email' => 'admin@bkk.example',
            'password' => Hash::make('password123'),
            'phone' => '081234567890',
            'is_active' => true,
            'data_consent' => true,
            'email_verified_at' => now(),
        ]);

        // Beri role admin
        $admin->roles()->attach(DB::table('roles')->where('name', 'admin')->first()->id);
    }
}
