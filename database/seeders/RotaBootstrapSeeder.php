<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Deploy-safe rota defaults. Runs on every Cloudron deploy after RolesAndPermissionsSeeder.
 */
class RotaBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RotaPermissionsSeeder::class);
    }
}
