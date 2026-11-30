<?php

use App\Core\Access\RoleName;
use App\Core\Navigation\Menu;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;
use Database\Seeders\Microsoft365BootstrapSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(Microsoft365BootstrapSeeder::class);
});

it('includes EASM and MyAPES Account labels in the staff Apps menu', function () {
    $staff = User::factory()->create()->assignRole(RoleName::Staff->value);

    $labels = collect(Menu::for($staff, MenuMode::Staff))
        ->flatMap(fn (NavGroup $group) => array_map(fn (NavItem $item) => $item->label, $group->items))
        ->all();

    expect($labels)->toContain('EASM', 'MyAPES Account');
});
