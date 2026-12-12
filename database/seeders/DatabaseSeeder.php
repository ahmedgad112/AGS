<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed reference data only. Create the first account with `php artisan agsync:create-admin`.
     */
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, ContentSeeder::class]);
    }
}
