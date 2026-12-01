<?php

use App\Core\Access\RoleName;
use App\Core\AdminDashboard\AdminDashboard;
use App\Core\Navigation\MenuMode;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Operations\Models\RotaWeek;
use Modules\Operations\Navigation\OperationsMenuContributor;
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
        ->get(route('operations.rota.index'))
        ->assertRedirect(route('operations.rota.weeks.show', $week, absolute: false));

    $this->actingAs($supervisor)
        ->get(route('operations.rota.index', ['skip_week_redirect' => 1]))
        ->assertOk()
        ->assertSee('My shifts', false);
});

it('hides shift template navigation from staff who cannot manage rotas', function () {
    $staff = Operations::member(RoleName::Staff);

    $this->actingAs($staff)
        ->get(route('operations.rota.index'))
        ->assertOk()
        ->assertSee('My shifts', false)
        ->assertDontSee('Shift templates', false)
        ->assertDontSee(route('operations.rota.templates.index'), false);
});

it('highlights this week on the week table and shows day-view controls', function () {
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, weekStart: $weekStart);
    $supervisor = Operations::member(RoleName::Supervisor);

    $this->actingAs($supervisor)
        ->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('This week', false)
        ->assertSee('data-rota-day-view', false)
        ->assertSee('data-rota-day-picker', false)
        ->assertSee('data-rota-day-prev', false)
        ->assertSee('data-rota-day-next', false);
});

it('links the admin rota shortcut and menu item to the staff rota index', function () {
    $manager = Operations::member(RoleName::Admin);
    $expected = route('operations.rota.index');

    $cards = app(AdminDashboard::class)->cardsFor($manager);
    $rotaCard = collect($cards)->firstWhere('key', 'operations-admin-rota-cover');

    expect($rotaCard)->not->toBeNull()
        ->and($rotaCard['href'])->toBe($expected);

    $groups = (new OperationsMenuContributor)->groups($manager, MenuMode::Admin);
    $rotaItem = collect($groups[0]->items)->first(fn ($item) => $item->key === 'operations-rota');

    expect($rotaItem)->not->toBeNull()
        ->and($rotaItem->routeName)->toBe('operations.rota.index');
});
