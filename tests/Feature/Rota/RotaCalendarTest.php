<?php

use App\Core\Access\RoleName;
use App\Core\Organisation\OrganisationMemberships;
use App\Core\Organisation\OrganisationUnits;
use App\Core\Organisation\OrganisationUnitType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Support\RotaCalendarContext;
use Tests\Support\Operations;

uses(RefreshDatabase::class);

/**
 * @return array<string, mixed>
 */
function calendarOrganisationFixture(): array
{
    Operations::seedRoles();

    $units = app(OrganisationUnits::class);
    $memberships = app(OrganisationMemberships::class);

    $division = $units->create([
        'type' => OrganisationUnitType::Division,
        'name' => 'Animal Care',
    ]);
    $rabbitDept = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Small Mammals',
        'parent_id' => $division->id,
    ]);
    $reptileDept = $units->create([
        'type' => OrganisationUnitType::Department,
        'name' => 'Reptiles and Amphibians',
        'parent_id' => $division->id,
    ]);
    $mainShelter = $units->create([
        'type' => OrganisationUnitType::Site,
        'name' => 'Main Shelter',
    ]);
    $smallMammalRoom = $units->create([
        'type' => OrganisationUnitType::InternalLocation,
        'name' => 'Small Mammal Room',
        'parent_id' => $mainShelter->id,
    ]);
    $reptileRoom = $units->create([
        'type' => OrganisationUnitType::InternalLocation,
        'name' => 'Reptile Room 1',
        'parent_id' => $mainShelter->id,
    ]);
    $rabbitTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Rabbit and Guinea Pig Care',
        'parent_id' => $rabbitDept->id,
        'usual_site_id' => $mainShelter->id,
    ]);
    $reptileTeam = $units->create([
        'type' => OrganisationUnitType::Team,
        'name' => 'Reptile Husbandry',
        'parent_id' => $reptileDept->id,
        'usual_site_id' => $mainShelter->id,
    ]);

    $site = Operations::site('Rabbit and Guinea Pig Care', 'Main Shelter');
    $supervisor = Operations::member(RoleName::Supervisor, ['team' => 'Rabbit and Guinea Pig Care']);
    $memberships->add($supervisor, $rabbitTeam, primary: true);

    $rabbitMember = User::factory()->create(['name' => 'Rabbit Carer', 'team' => 'Rabbit and Guinea Pig Care'])->assignRole(RoleName::Staff->value);
    $reptileMember = User::factory()->create(['name' => 'Reptile Carer', 'team' => 'Reptile Husbandry'])->assignRole(RoleName::Staff->value);
    $memberships->add($rabbitMember, $rabbitTeam, primary: true);
    $memberships->add($reptileMember, $reptileTeam, primary: true);

    $dualMember = User::factory()->create(['name' => 'Dual Team Pat', 'team' => 'Rabbit and Guinea Pig Care'])->assignRole(RoleName::Staff->value);
    $memberships->add($dualMember, $rabbitTeam, primary: true);
    $memberships->add($dualMember, $reptileTeam, primary: false);

    $weekStart = CarbonImmutable::parse('2026-12-07');
    $week = Operations::week($site, weekStart: $weekStart);

    Operations::shift($week, $rabbitMember, $weekStart->setTime(9, 0), role: 'Small Mammal Room · Morning feed');
    Operations::shift($week, $reptileMember, $weekStart->setTime(10, 0), role: 'Reptile Room 1 · Habitat check');
    Operations::shift($week, $dualMember, $weekStart->addDay()->setTime(11, 0), role: 'Small Mammal Room · Lunch');

    return compact(
        'site',
        'supervisor',
        'rabbitTeam',
        'reptileTeam',
        'smallMammalRoom',
        'reptileRoom',
        'rabbitMember',
        'reptileMember',
        'dualMember',
        'week',
        'weekStart',
    );
}

it('defaults to the current week on the calendar', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00:00'));
    $fixture = calendarOrganisationFixture();

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', ['site' => $fixture['site']->id]))
        ->assertOk()
        ->assertSee('data-rota-calendar', false)
        ->assertSee('Week of 7 December 2026', false);
});

it('opens the month and day views on the requested dates', function () {
    $fixture = calendarOrganisationFixture();

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'view' => RotaCalendarContext::VIEW_MONTH,
            'date' => '2026-12-15',
        ]))
        ->assertOk()
        ->assertSee('data-rota-month-view', false)
        ->assertSee('December 2026', false);

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'view' => RotaCalendarContext::VIEW_DAY,
            'date' => '2026-12-08',
        ]))
        ->assertOk()
        ->assertSee('data-rota-day-only-view', false)
        ->assertSee('Tuesday 8 December 2026', false);
});

it('filters by team and internal location', function () {
    $fixture = calendarOrganisationFixture();

    $rabbitHtml = $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'team' => $fixture['rabbitTeam']->id,
        ]))
        ->assertOk()
        ->getContent();

    expect($rabbitHtml)
        ->toContain('data-rota-row="user:'.$fixture['rabbitMember']->id.'"')
        ->not->toContain('data-rota-row="user:'.$fixture['reptileMember']->id.'"');

    $reptileHtml = $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'team' => $fixture['reptileTeam']->id,
        ]))
        ->assertOk()
        ->getContent();

    expect($reptileHtml)
        ->toContain('data-rota-row="user:'.$fixture['reptileMember']->id.'"')
        ->not->toContain('data-rota-row="user:'.$fixture['rabbitMember']->id.'"');

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'internal_location' => $fixture['smallMammalRoom']->id,
        ]))
        ->assertOk()
        ->assertSee('Small Mammal Room · Morning feed', false)
        ->assertDontSee('Reptile Room 1 · Habitat check', false);

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'internal_location' => $fixture['reptileRoom']->id,
        ]))
        ->assertOk()
        ->assertSee('Reptile Room 1 · Habitat check', false)
        ->assertDontSee('Small Mammal Room · Morning feed', false);
});

it('lists a dual-team person only once in the by person week grid', function () {
    $fixture = calendarOrganisationFixture();

    $html = $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'layout' => RotaCalendarContext::LAYOUT_PERSON,
        ]))
        ->assertOk()
        ->getContent();

    expect(substr_count($html, 'data-rota-row="user:'.$fixture['dualMember']->id.'"'))->toBe(1);
});

it('exposes the date changer controls and keyboard hooks', function () {
    $fixture = calendarOrganisationFixture();

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', ['site' => $fixture['site']->id]))
        ->assertOk()
        ->assertSee('data-rota-calendar-prev', false)
        ->assertSee('data-rota-calendar-next', false)
        ->assertSee('data-rota-calendar-today', false)
        ->assertSee('data-rota-date-picker', false)
        ->assertSee('data-rota-week-picker', false)
        ->assertSee('data-rota-calendar-keyboard', false);
});

it('publishes a single week from month view without affecting other weeks', function () {
    $fixture = calendarOrganisationFixture();

    $otherWeek = Operations::week($fixture['site'], RotaWeek::STATUS_DRAFT, $fixture['weekStart']->addWeek());

    $this->actingAs($fixture['supervisor'])
        ->post(route('rota.weeks.publish', $fixture['week']))
        ->assertRedirect();

    expect($fixture['week']->fresh()->status)->toBe(RotaWeek::STATUS_PUBLISHED)
        ->and($otherWeek->fresh()->status)->toBe(RotaWeek::STATUS_DRAFT);

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'view' => RotaCalendarContext::VIEW_MONTH,
            'date' => $fixture['weekStart']->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('data-rota-month-publish', false)
        ->assertSee('Publish week of 7 December 2026', false);
});
