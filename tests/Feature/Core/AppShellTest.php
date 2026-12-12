<?php

use App\Core\Access\RoleName;
use App\Core\Navigation\Menu;
use App\Core\Navigation\MenuMode;
use App\Core\Navigation\NavGroup;
use App\Core\Navigation\NavItem;
use App\Models\User;
use Database\Seeders\CommunicationsPermissionsSeeder;
use Database\Seeders\HelpdeskPermissionsSeeder;
use Database\Seeders\LearningPermissionsSeeder;
use Database\Seeders\Microsoft365PermissionsSeeder;
use Database\Seeders\OperationsPermissionsSeeder;
use Database\Seeders\PeoplePermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\RotaPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(CommunicationsPermissionsSeeder::class);
    $this->seed(Microsoft365PermissionsSeeder::class);
    $this->seed(OperationsPermissionsSeeder::class);
    $this->seed(RotaPermissionsSeeder::class);
    $this->seed(PeoplePermissionsSeeder::class);
    $this->seed(LearningPermissionsSeeder::class);
    $this->seed(HelpdeskPermissionsSeeder::class);
});

function userWithRole(RoleName $role): User
{
    return User::factory()->create(['name' => 'Sam Example'])->assignRole($role->value);
}

/**
 * @return list<string>
 */
function menuKeysFor(User $user, ?MenuMode $mode = null): array
{
    return collect(Menu::for($user, $mode))
        ->flatMap(fn (NavGroup $group) => array_map(fn (NavItem $item) => $item->key, $group->items))
        ->all();
}

it('sends guests from the dashboard to the sign-in page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('sends signed-in people from the home page to the dashboard', function () {
    $this->actingAs(userWithRole(RoleName::Staff))->get('/')->assertRedirect(route('dashboard'));
});

it('refuses the dashboard to someone with no intranet role', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertForbidden();
});

it('shows the dashboard to every intranet role', function (RoleName $role) {
    $this->actingAs(userWithRole($role))->get(route('dashboard'))->assertOk();
})->with(RoleName::cases());

it('shows menu items only to roles with their permission', function (RoleName $role, array $visible, array $hidden) {
    $keys = menuKeysFor(userWithRole($role), MenuMode::Staff);

    expect($keys)->toContain('dashboard', 'teams', 'updates', 'directory', 'rota-home', 'help-desk');
    foreach ($visible as $key) {
        expect($keys)->toContain($key);
    }
    foreach ($hidden as $key) {
        expect($keys)->not->toContain($key);
    }
})->with([
    'staff' => [RoleName::Staff, ['agreements-mine'], ['hr-records', 'agreements-register', 'roles', 'audit']],
    'volunteer' => [RoleName::Volunteer, ['agreements-mine'], ['hr-records', 'agreements-register', 'roles', 'audit']],
    'student' => [RoleName::Student, ['agreements-mine'], ['hr-records', 'agreements-register', 'roles', 'audit']],
    'supervisor' => [RoleName::Supervisor, ['agreements-mine'], ['hr-records', 'agreements-register', 'roles', 'audit']],
    'management' => [RoleName::Management, ['hr-records', 'agreements-mine'], ['agreements-register', 'roles', 'audit']],
    'hr' => [RoleName::Hr, ['hr-records', 'agreements-mine', 'access-review'], ['agreements-register', 'roles', 'audit', 'legal-pages']],
    'legal' => [RoleName::Legal, ['agreements-register', 'agreements-mine', 'legal-pages', 'legal-footer-links', 'legal-acceptance'], ['hr-records', 'roles', 'audit', 'access-review']],
    'it' => [RoleName::It, ['agreements-mine', 'helpdesk-it'], ['hr-records', 'agreements-register', 'roles', 'audit', 'helpdesk-management']],
    'admin' => [RoleName::Admin, ['hr-records', 'agreements-register', 'agreements-mine'], ['roles', 'audit']],
]);

it('keeps system admin items out of the Staff menu for admins', function () {
    $keys = menuKeysFor(userWithRole(RoleName::Admin), MenuMode::Staff);

    foreach (['admin-overview', 'roles', 'audit', 'system', 'totp'] as $adminOnlyKey) {
        expect($keys)->not->toContain($adminOnlyKey);
    }

    expect($keys)->toContain('hr-records', 'agreements-register', 'agreements-mine', 'updates', 'access-review');
});

it('puts plugin settings in the Staff Manage section for permitted admins', function () {
    $menu = collect(Menu::for(userWithRole(RoleName::Admin), MenuMode::Staff));
    $manage = $menu->firstWhere('key', 'manage');

    expect($menu->pluck('heading'))->toContain('Manage')
        ->and(collect($manage?->items ?? [])->pluck('key')->all())->toContain(
            'operations-forms',
            'helpdesk-topics',
            'm365-links',
        )
        ->and(collect($manage?->items ?? [])->pluck('key')->all())->not->toContain('operations-sites')
        ->and(collect($manage?->items ?? [])->pluck('key')->all())->not->toContain('modules');
});

it('shows only the Admin inventory in the Admin panel, starting with the overview', function () {
    $user = userWithRole(RoleName::Admin);
    $menu = collect(Menu::for($user, MenuMode::Admin));
    $keys = menuKeysFor($user, MenuMode::Admin);

    expect($keys)->toContain('admin-overview', 'roles', 'audit', 'access-review', 'system', 'totp')
        ->and($keys[0])->toBe('admin-overview')
        ->and($keys)->not->toContain('dashboard', 'updates', 'directory')
        ->and($menu->pluck('heading')->all())->toContain(
            'Dashboard',
            'Users and access',
            'System',
            'Modules',
            'Organisation',
            'Rota',
        )
        ->and($menu->pluck('heading')->all())->not->toContain('Admin', 'Apps and content', 'Help desk', 'Operations admin', 'Help desk admin', 'Microsoft 365 admin');

    $roles = collect($menu->firstWhere('key', 'admin-users')?->items ?? [])->firstWhere('key', 'roles');
    expect($roles?->description)->not->toBeEmpty();
});

it('gives non-admins the Staff menu even if asked for the Admin panel', function () {
    $keys = menuKeysFor(userWithRole(RoleName::Hr), MenuMode::Admin);

    expect($keys)->toContain('dashboard', 'updates')
        ->and($keys)->not->toContain('admin-overview', 'roles');
});

it('leaves out a menu group when none of its items are allowed', function () {
    $headings = collect(Menu::for(userWithRole(RoleName::Staff), MenuMode::Staff))->pluck('heading');

    expect($headings)->not->toContain('Admin', 'HR and legal')
        ->and($headings)->not->toContain('More');
});

it('keeps Agreements and Help separate without duplicating HR', function () {
    $menu = collect(Menu::for(userWithRole(RoleName::Admin), MenuMode::Staff));
    $help = $menu->firstWhere('key', 'help');
    $agreements = $menu->firstWhere('key', 'agreements');

    expect($menu->pluck('heading'))->toContain('Help', 'Agreements', 'Work', 'Rota', 'HR')
        ->and($menu->pluck('heading'))->not->toContain('More', 'HR and legal', 'Support', 'Support extras', 'Operations')
        ->and(collect($agreements?->items ?? [])->pluck('key')->all())->toContain('agreements-register', 'agreements-mine')
        ->and(collect($help?->items ?? [])->pluck('key')->all())->toContain('access-guide', 'change-log')
        ->not->toContain('hr');
});

it('trims the volunteer and student menus to roles they can use', function (RoleName $role, array $hidden) {
    $keys = menuKeysFor(userWithRole($role), MenuMode::Staff);

    foreach ($hidden as $key) {
        expect($keys)->not->toContain($key);
    }
})->with([
    'volunteer' => [RoleName::Volunteer, ['hr-appraisals', 'timesheets', 'students', 'learning-grades', 'hiring-vacancies']],
    'student' => [RoleName::Student, ['hr-appraisals', 'timesheets', 'hiring-vacancies']],
]);

it('keeps student placements, learning and HR self-service in the student menu', function () {
    $keys = menuKeysFor(userWithRole(RoleName::Student), MenuMode::Staff);

    expect($keys)->toContain(
        'students',
        'learning-mine',
        'learning-grades',
        'hr-leave',
        'hr-training',
        'hr-recognition',
        'clock',
        'rota-home',
    );
});

it('keeps account links out of People and in the user menu only', function () {
    $user = userWithRole(RoleName::Staff);
    $people = collect(Menu::for($user, MenuMode::Staff))->firstWhere('key', 'people');

    expect(collect($people->items)->pluck('key')->all())
        ->toContain('directory', 'org-chart')
        ->not->toContain('profile', 'notifications', 'security', 'students');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-workspace-user-menu', false)
        ->assertSee('data-nav-key="profile"', false)
        ->assertSee('Notification settings')
        ->assertSee('Sign out');
});

it('renders the shell with a skip link, labelled menu and the current page marked', function () {
    $response = $this->actingAs(userWithRole(RoleName::Admin))
        ->get(route('admin.roles.index'))
        ->assertOk();

    $response->assertSee('href="#main-content"', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('aria-label="Main menu"', false)
        ->assertSee('data-workspace-phone-menu-open', false)
        ->assertSee('aria-controls="phone-menu-panel"', false)
        ->assertSee('data-workspace-top-nav', false)
        ->assertSee('data-workspace-disclosure-trigger', false)
        ->assertSee('sg-mega-panel', false)
        ->assertSee('data-workspace-user-menu', false)
        ->assertSee('Sam Example')
        ->assertSee('SE')
        ->assertSee('data-panel-switch', false)
        ->assertSee('id="notification-bell-panel"', false)
        ->assertSee('data-notification-bell', false);

    expect($response->getContent())->toMatch('/data-nav-key="roles"\s+aria-current="page"/');
});

it('puts Intranet and Admin panel links in the account menu for admins, marking the active panel', function () {
    $admin = userWithRole(RoleName::Admin);

    $adminPage = $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk()->getContent();
    expect($adminPage)
        ->toContain('aria-label="Switch panel"')
        ->toContain('data-panel-switch')
        ->toContain('sg-user-menu__panels')
        ->not->toContain('sg-switch--topbar')
        ->toMatch('/data-nav-key="admin-panel"[^>]*aria-current="true"/')
        ->toMatch('/data-nav-key="staff-panel"/')
        ->toContain('Intranet')
        ->toContain('Admin panel')
        ->not->toContain('data-brand-panel')
        ->not->toContain('Staff panel');

    $staffPage = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
    expect($staffPage)
        ->toMatch('/data-nav-key="staff-panel"[^>]*aria-current="true"/')
        ->toContain('Intranet')
        ->not->toContain('data-brand-panel')
        ->not->toContain('sg-switch--topbar')
        ->not->toContain('Normal')
        ->not->toContain('Menu mode');
});

it('does not render hidden menu items or the Admin switcher for non-admins', function () {
    $this->actingAs(userWithRole(RoleName::Volunteer))->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('data-nav-key="roles"', false)
        ->assertDontSee('data-nav-key="agreements-register"', false)
        ->assertDontSee('data-panel-switch', false)
        ->assertSee('data-brand-panel>APES CIC<', false)
        ->assertDontSee('Staff panel')
        ->assertDontSee('data-nav-key="staff-panel"', false);
});

it('opens Teams in a new tab and marks planned features as not available yet', function () {
    $this->actingAs(userWithRole(RoleName::Staff))->get(route('dashboard'))
        ->assertSee(Menu::TEAMS_URL, false)
        ->assertSee('(opens in a new tab)');

    $staffMenu = collect(Menu::for(userWithRole(RoleName::Admin), MenuMode::Staff));
    $soon = collect($staffMenu->flatMap(fn ($group) => $group->items))->firstWhere('key', 'legal-audit');
    expect($soon)->not->toBeNull()
        ->and($soon->isSoon())->toBeTrue();
});

it('shows the Admin panel to an admin on an admin route', function () {
    $this->actingAs(userWithRole(RoleName::Admin))
        ->get(route('admin.roles.index'))
        ->assertOk()
        ->assertSee('data-nav-key="roles"', false)
        ->assertDontSee('data-nav-key="updates"', false);
});

it('exposes desktop mega menus and a phone menu button without the old rail drawer', function () {
    $html = $this->actingAs(userWithRole(RoleName::Staff))
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('data-workspace-phone-menu-open')
        ->toContain('aria-controls="phone-menu-panel"')
        ->toContain('data-workspace-phone-menu-panel')
        ->toContain('data-workspace-phone-disclosure-trigger')
        ->toContain('data-lucide="menu"')
        ->not->toContain('data-workspace-menu-open')
        ->not->toContain('aria-controls="workspace-drawer"')
        ->not->toContain('data-workspace-drawer')
        ->not->toContain('data-workspace-rail')
        ->toContain('sg-mega-panel')
        ->toContain('data-workspace-user-menu-trigger')
        ->toContain('data-notification-bell-toggle')
        ->toContain('data-workspace-disclosure-trigger')
        ->toContain('data-workspace-top-nav-more')
        ->not->toContain('More sections')
        ->and(substr_count($html, 'id="notification-bell-panel"'))->toBe(1);
});

it('hides the horizontal top nav on phone and keeps mega menus from 64rem', function () {
    $css = file_get_contents(base_path('resources/css/shell.css'));

    expect($css)
        ->toContain('@media (max-width: 63.9375rem)')
        ->toContain('.sg-top-nav')
        ->toContain('display: none !important')
        ->toContain('.sg-phone-menu__open')
        ->toContain('@media (min-width: 64rem)')
        ->toContain('.sg-phone-menu-dock');
});

it('renders Home as a direct dashboard link without a section dropdown', function () {
    $html = $this->actingAs(userWithRole(RoleName::Staff))
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('class="sg-top-nav__link"')
        ->toContain('class="sg-top-nav__icon"')
        ->toContain('data-lucide="layout-dashboard"')
        ->toMatch('/href="'.preg_quote(route('dashboard'), '/').'"\s+class="sg-top-nav__link"/')
        ->toMatch('/data-nav-key="dashboard"[^>]*aria-current="page"/')
        ->not->toContain('id="top-nav-panel-home"')
        ->not->toContain('aria-controls="top-nav-panel-home"')
        ->toContain('id="top-nav-panel-communications"')
        ->toContain('sg-mega-panel')
        ->toContain('data-top-nav-heading="Work"')
        ->toContain('data-top-nav-heading="Rota"')
        ->not->toContain('data-top-nav-heading="Work and rota"')
        ->not->toContain('data-top-nav-heading="Operations"')
        ->not->toContain('data-top-nav-heading="Learning"');
});

it('keeps the top nav on one row without a clipping horizontal scroll', function () {
    $css = file_get_contents(base_path('resources/css/shell.css'));

    expect($css)
        ->toContain('.sg-top-nav')
        ->toContain('flex-wrap: nowrap')
        ->toContain('overflow: visible')
        ->not->toContain('overflow-x: auto')
        ->toContain('.sg-mega-panel')
        ->toContain('minmax(14rem, 1fr)')
        ->toContain('.sg-mega-panel[data-columns=\'2\']')
        ->toContain('min-width: min(34rem, 94vw)')
        ->toContain('.sg-top-nav .sg-mega-panel')
        ->toContain('translateX(-50%)')
        ->toContain('.sg-top-nav__link')
        ->toContain('.sg-top-nav__more');
});

it('keeps shell icon and account targets at least 44 CSS pixels', function () {
    $css = file_get_contents(base_path('resources/css/shell.css'));

    expect($css)
        ->toContain('.sg-icon-btn')
        ->toContain('min-width: 2.75rem')
        ->toContain('min-height: 2.75rem')
        ->toContain('.sg-user-menu__trigger')
        ->toContain('.sg-phone-menu__group-trigger')
        ->toContain('@media (max-width: 22.5rem)')
        ->toContain('.sg-user-menu__panel')
        ->toContain('background: var(--sg-drawer-surface)');
});

it('sets the main content column to 95 percent of the viewport width', function () {
    $appCss = file_get_contents(base_path('resources/css/app.css'));
    $shellCss = file_get_contents(base_path('resources/css/shell.css'));

    expect($appCss)->toContain('--container-panel: 95%')
        ->and($shellCss)->toContain('width: var(--container-panel)')
        ->and($shellCss)->toContain('max-width: var(--container-panel)');
});
