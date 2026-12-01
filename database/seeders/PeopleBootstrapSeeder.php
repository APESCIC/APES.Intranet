<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Deploy-safe People module permissions. Runs on every Cloudron deploy after
 * RolesAndPermissionsSeeder (deploy/cloudron/activate-release.sh).
 */
class PeopleBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PeoplePermissionsSeeder::class);
    }
}
