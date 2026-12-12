<?php

use App\Core\Access\RoleName;
use App\Core\AdminDashboard\AdminDashboard;
use App\Core\Navigation\MenuMode;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Navigation\RotaMenuContributor;
use Tests\Support\Operations;

uses(RefreshDatabase::class);

beforeEach(function () {
    Operations::seedRoles();
    $this->site = Operations::site();
});

it('redirects a manager with a current-week rota to the person-by-day table', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00'));
    $weekStart = CarbonImmutable::parse('2026-12-01')->startOfWeek(CarbonImmutable::MONDAY);
    $week = Operations::week($this->site, status: RotaWeek::STATUS_DRAFT, weekStart: $weekStart);
    $supervisor = Operations::member(RoleName::Supervisor);

    $this->actingAs($supervisor)
        ->get(route('rota.index'))
        ->assertRedirect(route('rota.calendar', [
            'site' => $this->site->id,
            'view' => 'week',
            'date' => $weekStart->toDateString(),
        ], absolute: false));

    $this->actingAs($supervisor)
        ->get(route('rota.index', ['skip_week_redirect' => 1]))
        ->assertOk()
        ->assertSee('My shifts', false);
});

it('hides shift template navigation from staff who cannot manage rotas', function () {
    $staff = Operations::member(RoleName::Staff);

    $this->actingAs($staff)
        ->get(route('rota.index'))
        ->assertOk()
        ->assertSee('My shifts', false)
        ->assertDontSee('Shift templates', false)
        ->assertDontSee(route('rota.templates.index'), false);
});

it('highlights this week on the week table and shows day-view controls', function () {
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, weekStart: $weekStart);
    $supervisor = Operations::member(RoleName::Supervisor);

    $this->actingAs($supervisor)
        ->get(route('rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('This week', false)
        ->assertSee('data-rota-day-view', false)
        ->assertSee('data-rota-day-picker', false)
        ->assertSee('data-rota-day-prev', false)
        ->assertSee('data-rota-day-next', false);
});

it('links the admin rota shortcut and menu item to the staff rota index', function () {
    $manager = Operations::member(RoleName::Admin);
    $expected = route('rota.index');

    $cards = app(AdminDashboard::class)->cardsFor($manager);
    $rotaCard = collect($cards)->firstWhere('key', 'rota-admin-cover');

    expect($rotaCard)->not->toBeNull()
        ->and($rotaCard['href'])->toBe($expected);

    $groups = (new RotaMenuContributor)->groups($manager, MenuMode::Admin);
    $rotaItem = collect($groups[0]->items)->first(fn ($item) => $item->key === 'rota-week');

    expect($rotaItem)->not->toBeNull()
        ->and($rotaItem->routeName)->toBe('rota.index');
});
