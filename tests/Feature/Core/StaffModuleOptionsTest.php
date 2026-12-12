<?php

use App\Core\Access\RoleName;
use App\Core\Staff\StaffModuleOptionsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Operations;

uses(RefreshDatabase::class);

beforeEach(function () {
    Operations::seedRoles();
    fakeCloudron($this);
});

it('hides the Options and settings button when the user lacks rota manage permission', function () {
    $staff = Operations::member(RoleName::Staff);

    $this->actingAs($staff)
        ->get(route('rota.index', ['skip_week_redirect' => 1]))
        ->assertOk()
        ->assertDontSee('data-staff-module-options-button', false);
});

it('shows the Options and settings button for rota managers', function () {
    $supervisor = Operations::member(RoleName::Supervisor);

    $this->actingAs($supervisor)
        ->get(route('rota.index'))
        ->assertOk()
        ->assertSee('data-staff-module-options-button', false)
        ->assertSee('Options and settings', false);
});

it('forbids the options hub without permission', function () {
    $staff = Operations::member(RoleName::Staff);

    $this->actingAs($staff)
        ->get(route('staff.module-options.show', 'rota'))
        ->assertForbidden();
});

it('lists shift templates on the rota options hub', function () {
    $supervisor = Operations::member(RoleName::Supervisor);

    $this->actingAs($supervisor)
        ->get(route('staff.module-options.show', 'rota'))
        ->assertOk()
        ->assertSee('data-staff-module-options-hub', false)
        ->assertSee('Shift templates', false)
        ->assertSee(route('rota.templates.index'), false);
});

it('does not offer the form builder options area without forms manage permission', function () {
    $staff = Operations::member(RoleName::Staff);

    expect(StaffModuleOptionsCatalog::userCanViewArea($staff, 'operations-forms'))->toBeFalse();

    $this->actingAs($staff)
        ->get(route('admin.operations.forms.index'))
        ->assertForbidden();
});

it('exposes catalog areas for each staff module options entry', function () {
    expect(array_keys(StaffModuleOptionsCatalog::areas()))->toContain(
        'rota',
        'operations-forms',
        'helpdesk',
        'microsoft-365',
    );
});
