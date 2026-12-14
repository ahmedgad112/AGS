<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * A deploy runs migrations, so the new permissions arrive with their tables. The seeder only adds
 * what is missing, so anything an administrator removed stays removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->run();
    }
};
