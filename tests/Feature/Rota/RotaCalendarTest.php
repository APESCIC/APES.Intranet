<?php

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Support\RotaCalendarContext;
use Tests\Support\Operations;
use Tests\Support\RotaCalendarFixture;

uses(RefreshDatabase::class);

it('defaults to the current week on the calendar', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00:00'));
    $fixture = RotaCalendarFixture::organisation();

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', ['site' => $fixture['site']->id]))
        ->assertOk()
        ->assertSee('data-rota-calendar', false)
        ->assertSee('Week of 7 December 2026', false);
});

it('opens the month and day views on the requested dates', function () {
    $fixture = RotaCalendarFixture::organisation();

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
    $fixture = RotaCalendarFixture::organisation();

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
    $fixture = RotaCalendarFixture::organisation();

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
    $fixture = RotaCalendarFixture::organisation();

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
    $fixture = RotaCalendarFixture::organisation();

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
