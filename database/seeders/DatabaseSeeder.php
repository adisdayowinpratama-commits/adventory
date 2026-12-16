<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        // Di production, password wajib diisi lewat environment agar tidak
        // ada akun dengan password default.
        $adminPassword = env('SEED_ADMIN_PASSWORD');
        $staffPassword = env('SEED_STAFF_PASSWORD');

        if (app()->isProduction() && (! $adminPassword || ! $staffPassword)) {
            throw new \RuntimeException(
                'Set SEED_ADMIN_PASSWORD dan SEED_STAFF_PASSWORD sebelum menjalankan seeder di production.'
            );
        }

        User::updateOrCreate(
            ['email' => 'admin@adventory.test'],
            [
                'name' => 'Administrator',
                'password' => $adminPassword ?: 'password',
                'role' => Role::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'petugas@adventory.test'],
            [
                'name' => 'Petugas Gudang',
                'password' => $staffPassword ?: 'password',
                'role' => Role::WarehouseStaff,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
