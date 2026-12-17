<?php

namespace App\Console\Commands;

use App\Models\Jurusan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class BkkInitCommand extends Command
{
    protected $signature = 'bkk:init';

    protected $description = 'Siapkan database, migrasi, role, jurusan, dan akun admin bawaan';

    public function handle(): int
    {
        $sqlitePath = database_path('database.sqlite');
        if (config('database.default') === 'sqlite' && ! file_exists($sqlitePath)) {
            touch($sqlitePath);
        }

        Artisan::call('migrate', ['--force' => true]);

        if (Role::count() === 0) {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RoleSeeder', '--force' => true]);
        }
        if (Jurusan::count() === 0) {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\JurusanSeeder', '--force' => true]);
        }

        if (! User::where('email', 'admin@bkk.example')->exists()) {
            $admin = User::create([
                'name' => 'Admin BKK',
                'email' => 'admin@bkk.example',
                'password' => Hash::make('password123'),
                'phone' => '081234567890',
                'is_active' => true,
                'data_consent' => true,
                'email_verified_at' => now(),
            ]);
            if ($role = Role::where('name', 'admin')->first()) {
                $admin->roles()->attach($role->id);
            }
            $this->info('Akun admin bawaan dibuat: admin@bkk.example / password123');
        }

        $this->info('Aplikasi BKK siap dijalankan.');

        return self::SUCCESS;
    }
}
