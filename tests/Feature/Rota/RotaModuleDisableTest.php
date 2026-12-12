<?php

use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use Database\Seeders\OperationsPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\RotaPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Operations;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(OperationsPermissionsSeeder::class);
    $this->seed(RotaPermissionsSeeder::class);
    Operations::site();
});

it('returns 404 for rota routes when the rota module is disabled but clock still works', function () {
    $member = Operations::member();
    $admin = User::factory()->create();

    $this->actingAs($member)->get(route('rota.index'))->assertOk();
    $this->actingAs($member)->get(route('operations.clock.index'))->assertOk();

    app(ModuleRegistry::class)->disable('rota', 'Test disable', $admin);

    $this->actingAs($member)->get(route('rota.index'))->assertNotFound();
    $this->actingAs($member)->get(route('operations.clock.index'))->assertOk();
});
