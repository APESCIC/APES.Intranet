<?php

use App\Core\Access\AccessGuideMatrix;
use App\Core\Access\AccessMatrix;
use App\Core\Access\IntranetGrants;
use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Operations\OperationsPermissions;
use Modules\Rota\RotaPermissions;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('sends guests to sign in', function () {
    $this->get(route('access-guide'))->assertRedirect(route('login'));
});

it('shows the page to every role', function (RoleName $role) {
    $user = User::factory()->create()->assignRole($role->value);

    $this->actingAs($user)->get(route('access-guide'))->assertOk()->assertSee('Who can see what');
})->with(RoleName::cases());

it('lists exactly the 9 approved groups with their roles', function () {
    $user = User::factory()->create()->assignRole(RoleName::Staff->value);

    $main = (string) str($this->actingAs($user)->get(route('access-guide'))->getContent())->after('<main')->before('</main>');

    preg_match_all('/<code class="text-sm">(intranet\.[a-z]+)<\/code>/', $main, $matches);
    expect($matches[1])->toBe(array_keys(config('intranet.group_roles')));

    foreach (RoleName::cases() as $role) {
        expect($main)->toContain(e($role->summary()));
    }
});

it('shows the role-by-capability matrix with every role column including IT', function () {
    $user = User::factory()->create()->assignRole(RoleName::Staff->value);

    $response = $this->actingAs($user)->get(route('access-guide'));

    $response
        ->assertSee('What each role can do', false)
        ->assertSee('Build and publish rotas', false);

    foreach (RoleName::cases() as $role) {
        $response->assertSee('>'.$role->label().'</th>', false);
    }
});

it('documents the D1 rota rule in the matrix', function () {
    $user = User::factory()->create()->assignRole(RoleName::Volunteer->value);

    $html = (string) $this->actingAs($user)->get(route('access-guide'))->getContent();

    expect(AccessGuideMatrix::cell(RoleName::Admin, 'rota-edit'))->toBe('Every team')
        ->and(AccessGuideMatrix::cell(RoleName::Management, 'rota-edit'))->toBe('Every team')
        ->and(AccessGuideMatrix::cell(RoleName::Hr, 'rota-edit'))->toBe('Every team')
        ->and(AccessGuideMatrix::cell(RoleName::Supervisor, 'rota-edit'))->toBe('Own team only')
        ->and(AccessGuideMatrix::cell(RoleName::Staff, 'rota-edit'))->toBe(AccessGuideMatrix::EMPTY)
        ->and(AccessGuideMatrix::cell(RoleName::Staff, 'rota-table'))->toBe('Yes')
        ->and(AccessGuideMatrix::cell(RoleName::Staff, 'my-shifts'))->toBe('Yes');

    expect($html)->toContain('Person-by-day rota week table (read only)');
});

it('matches shipped grants for every role and capability row', function (RoleName $role) {
    $grants = IntranetGrants::roleGrants()[$role->value] ?? [];

    foreach (AccessGuideMatrix::rows() as $row) {
        $cell = AccessGuideMatrix::cell($role, $row['id']);

        if ($row['id'] === 'rota-edit') {
            if (in_array(RotaPermissions::MANAGE_ALL, $grants, true)) {
                expect($cell)->toBe('Every team');
            } elseif (in_array(RotaPermissions::MANAGE, $grants, true)) {
                expect($cell)->toBe('Own team only');
            } else {
                expect($cell)->toBe(AccessGuideMatrix::EMPTY);
            }

            continue;
        }

        if (in_array($row['id'], ['team-approve', 'student-hours'], true)) {
            if (in_array(AccessMatrix::TEAM_MANAGE, $grants, true)) {
                expect($cell)->toBe('Every team');
            } elseif (in_array(AccessMatrix::TEAM_SUPERVISE, $grants, true)) {
                expect($cell)->toBe('Own team only');
            } else {
                expect($cell)->toBe(AccessGuideMatrix::EMPTY);
            }

            continue;
        }

        if ($row['id'] === 'intranet' || $row['id'] === 'my-shifts') {
            expect($cell)->toBe(in_array(AccessMatrix::INTRANET_ACCESS, $grants, true) ? 'Yes' : AccessGuideMatrix::EMPTY);

            continue;
        }

        $permission = match ($row['id']) {
            'rota-table' => RotaPermissions::VIEW,
            'tasks' => OperationsPermissions::TASKS_MANAGE,
            'forms' => OperationsPermissions::FORMS_MANAGE,
            'sites' => OperationsPermissions::SITES_MANAGE,
            'hr-records' => 'hr.access',
            'special-category' => 'hr.special_category.view',
            'appraisals' => 'hr.appraisals.use',
            'hiring' => 'hiring.access',
            'student-placements' => 'people.students.view',
            'legal-records' => AccessMatrix::LEGAL_ACCESS,
            'legal-pages' => AccessMatrix::LEGAL_PAGES_MANAGE,
            'comms-publish' => 'comms.publish',
            'helpdesk-it' => 'helpdesk.queue.it',
            'helpdesk-management' => 'helpdesk.queue.management',
            'learning' => 'learning.access',
            'student-area' => AccessMatrix::STUDENT_AREA,
            'admin-panel' => AccessMatrix::ADMIN_ROLES_VIEW,
            'access-review' => AccessMatrix::ACCESS_REVIEW_VIEW,
            default => null,
        };

        expect($permission)->not->toBeNull("row {$row['id']}");
        expect($cell)->toBe(in_array($permission, $grants, true) ? 'Yes' : AccessGuideMatrix::EMPTY);
    }
})->with(RoleName::cases());

it('highlights the signed-in member primary role column', function (RoleName $role) {
    $user = User::factory()->create()->assignRole($role->value);

    $this->actingAs($user)->get(route('access-guide'))
        ->assertOk()
        ->assertSee('Your primary role column is highlighted', false);
})->with(RoleName::cases());

it('says admin and management can see HR records and that access is audited', function () {
    $user = User::factory()->create()->assignRole(RoleName::Volunteer->value);

    $this->actingAs($user)->get(route('access-guide'))
        ->assertSee('HR records</strong> can be seen by HR, management and admin', false)
        ->assertSee('Legal pages</strong>', false)
        ->assertSee('drafted and published by legal and admin')
        ->assertSee('Access is audited')
        ->assertSee('This applies to admin too');
});

it('links the page from the menu for everyone', function () {
    $user = User::factory()->create()->assignRole(RoleName::Student->value);

    $this->actingAs($user)->get(route('dashboard'))->assertSee('data-nav-key="access-guide"', false);
});
