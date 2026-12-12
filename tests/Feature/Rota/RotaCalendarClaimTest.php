<?php

use App\Core\Organisation\OrganisationUnit;
use App\Core\Organisation\OrganisationUnitType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rota\Models\Roster;
use Modules\Rota\Models\ShiftRequest;
use Modules\Rota\Services\RosterMembers;
use Modules\Rota\Support\RotaCalendarContext;
use Tests\Support\Operations;
use Tests\Support\RotaCalendarFixture;

uses(RefreshDatabase::class);

/**
 * @return array<string, mixed>
 */
function calendarClaimFixture(): array
{
    $fixture = RotaCalendarFixture::organisation();

    $mainShelterUnit = OrganisationUnit::query()
        ->where('type', OrganisationUnitType::Site->value)
        ->where('name', 'Main Shelter')
        ->firstOrFail();

    $roster = Roster::query()->create([
        'organisation_unit_id' => $mainShelterUnit->getKey(),
        'label' => 'Main Shelter rota',
        'operations_site_id' => $fixture['site']->getKey(),
    ]);

    $rosterMembers = app(RosterMembers::class);
    $rosterMembers->add($roster, $fixture['rabbitMember'], $fixture['supervisor'], autoAdded: false);

    $eveningStart = $fixture['weekStart']->addDays(5)->setTime(17, 0);
    $eveningFeed = Operations::shift($fixture['week'], null, $eveningStart, 4, 'Evening feed');

    $weekCalendar = route('rota.calendar', [
        'site' => $fixture['site']->id,
        'view' => RotaCalendarContext::VIEW_WEEK,
        'date' => $fixture['weekStart']->toDateString(),
    ]);

    $dayCalendar = route('rota.calendar', [
        'site' => $fixture['site']->id,
        'view' => RotaCalendarContext::VIEW_DAY,
        'date' => $eveningStart->toDateString(),
    ]);

    return array_merge($fixture, compact('roster', 'eveningFeed', 'weekCalendar', 'dayCalendar', 'eveningStart'));
}

it('shows a claim button on the week calendar for an eligible roster member', function () {
    $fixture = calendarClaimFixture();

    $this->actingAs($fixture['rabbitMember'])
        ->get($fixture['weekCalendar'])
        ->assertOk()
        ->assertSee('Evening feed', false)
        ->assertSee('data-rota-claim-form', false);

    $this->actingAs($fixture['reptileMember'])
        ->get($fixture['weekCalendar'])
        ->assertOk()
        ->assertSee('Evening feed', false)
        ->assertDontSee('data-rota-claim-form', false);
});

it('shows a claim button on the day calendar for an eligible roster member', function () {
    $fixture = calendarClaimFixture();

    $this->actingAs($fixture['rabbitMember'])
        ->get($fixture['dayCalendar'])
        ->assertOk()
        ->assertSee('data-rota-day-only-view', false)
        ->assertSee('data-rota-claim-form', false);

    $this->actingAs($fixture['reptileMember'])
        ->get($fixture['dayCalendar'])
        ->assertOk()
        ->assertDontSee('data-rota-claim-form', false);
});

it('lets an eligible member claim Evening feed at Main Shelter from the calendar and blocks someone off the roster', function () {
    $fixture = calendarClaimFixture();

    $this->actingAs($fixture['rabbitMember'])
        ->from($fixture['weekCalendar'])
        ->post(route('rota.claim', $fixture['eveningFeed']))
        ->assertRedirect($fixture['weekCalendar'])
        ->assertSessionHas('status');

    expect(ShiftRequest::query()->where('shift_id', $fixture['eveningFeed']->id)->where('requester_id', $fixture['rabbitMember']->id)->exists())
        ->toBeTrue();

    $this->actingAs($fixture['reptileMember'])
        ->from($fixture['weekCalendar'])
        ->post(route('rota.claim', $fixture['eveningFeed']))
        ->assertSessionHasErrors('claim');

    expect(ShiftRequest::query()->where('shift_id', $fixture['eveningFeed']->id)->count())->toBe(1);
});

it('keeps claim controls usable at 390px on the calendar', function () {
    $fixture = calendarClaimFixture();

    $html = $this->actingAs($fixture['rabbitMember'])
        ->get($fixture['weekCalendar'])
        ->assertOk()
        ->getContent();

    expect($html)->toContain('max-width: 24.375rem')
        ->and($html)->toContain('[data-rota-claim]');
});
