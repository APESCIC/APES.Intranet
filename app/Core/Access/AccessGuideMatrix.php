<?php

namespace App\Core\Access;

use Modules\Communications\CommunicationsPermissions;
use Modules\Helpdesk\HelpdeskPermissions;
use Modules\Hiring\HiringPermissions;
use Modules\Hr\HrPermissions;
use Modules\Learning\LearningPermissions;
use Modules\Operations\OperationsPermissions;
use Modules\People\PeoplePermissions;
use Modules\Rota\RotaPermissions;

/**
 * Plain-English capability rows for Who can see what, derived from {@see IntranetGrants}.
 */
final class AccessGuideMatrix
{
    public const EMPTY = '—';

    /**
     * Matrix columns: every approved role, most senior first (matches precedence).
     *
     * @return list<RoleName>
     */
    public static function columns(): array
    {
        return RoleName::byPrecedence();
    }

    /**
     * @return list<array{section: string, rows: list<array{id: string, capability: string, cells: array<string, string>}>}>
     */
    public static function sections(): array
    {
        $grants = IntranetGrants::roleGrants();

        $sections = [
            [
                'section' => 'Everyday intranet',
                'rows' => [
                    self::row('intranet', 'Use the intranet', $grants, fn (string $role) => self::yesWhen($grants, $role, AccessMatrix::INTRANET_ACCESS)),
                    self::row('my-shifts', 'My shifts (your own)', $grants, fn (string $role) => self::yesWhen($grants, $role, AccessMatrix::INTRANET_ACCESS)),
                ],
            ],
            [
                'section' => 'Rotas and operations',
                'rows' => [
                    self::row(
                        'rota-table',
                        'Person-by-day rota week table (read only)',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, RotaPermissions::VIEW),
                    ),
                    self::row(
                        'rota-edit',
                        'Build and publish rotas',
                        $grants,
                        fn (string $role) => self::rotaEditCell($grants, $role),
                    ),
                    self::row(
                        'team-approve',
                        'Approve shift swaps, timesheets and checklists for a team',
                        $grants,
                        fn (string $role) => self::teamScopeCell($grants, $role),
                    ),
                    self::row(
                        'student-hours',
                        'Approve student placement hours for a team',
                        $grants,
                        fn (string $role) => self::teamScopeCell($grants, $role),
                    ),
                    self::row(
                        'tasks',
                        'Assign tasks to people, teams and shifts',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, OperationsPermissions::TASKS_MANAGE),
                    ),
                    self::row(
                        'forms',
                        'Build, publish and export staff forms',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, OperationsPermissions::FORMS_MANAGE),
                    ),
                    self::row(
                        'sites',
                        'Manage operations sites and geofence areas',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, OperationsPermissions::SITES_MANAGE),
                    ),
                ],
            ],
            [
                'section' => 'People and HR',
                'rows' => [
                    self::row(
                        'hr-records',
                        'HR records',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, HrPermissions::ACCESS),
                    ),
                    self::row(
                        'special-category',
                        'DBS checks and health information',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, HrPermissions::SPECIAL_CATEGORY_VIEW),
                    ),
                    self::row(
                        'appraisals',
                        'Appraisals (as a member or manager)',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, HrPermissions::APPRAISALS_USE),
                    ),
                    self::row(
                        'hiring',
                        'Vacancies and the hiring pipeline',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, HiringPermissions::ACCESS),
                    ),
                    self::row(
                        'student-placements',
                        'Student placements and placement hours',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, PeoplePermissions::STUDENTS_VIEW),
                    ),
                ],
            ],
            [
                'section' => 'Legal and communications',
                'rows' => [
                    self::row(
                        'legal-records',
                        'Agreements and legal records',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, AccessMatrix::LEGAL_ACCESS),
                    ),
                    self::row(
                        'legal-pages',
                        'Draft and publish legal pages and footer links',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, AccessMatrix::LEGAL_PAGES_MANAGE),
                    ),
                    self::row(
                        'comms-publish',
                        'Publish updates, events and handbook chapters',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, CommunicationsPermissions::PUBLISH),
                    ),
                ],
            ],
            [
                'section' => 'Help desk',
                'rows' => [
                    self::row(
                        'helpdesk-it',
                        'Work the IT help desk queue',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, HelpdeskPermissions::QUEUE_IT),
                    ),
                    self::row(
                        'helpdesk-management',
                        'Work the Management help desk queue',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, HelpdeskPermissions::QUEUE_MANAGEMENT),
                    ),
                ],
            ],
            [
                'section' => 'Learning',
                'rows' => [
                    self::row(
                        'learning',
                        'Learning area (courses and My learning)',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, LearningPermissions::ACCESS),
                    ),
                    self::row(
                        'student-area',
                        'Student area',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, AccessMatrix::STUDENT_AREA),
                    ),
                ],
            ],
            [
                'section' => 'Administration',
                'rows' => [
                    self::row(
                        'admin-panel',
                        'Admin panel (roles, audit, modules, system)',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, AccessMatrix::ADMIN_ROLES_VIEW),
                    ),
                    self::row(
                        'access-review',
                        'Quarterly group membership and access review',
                        $grants,
                        fn (string $role) => self::yesWhen($grants, $role, AccessMatrix::ACCESS_REVIEW_VIEW),
                    ),
                ],
            ],
        ];

        return $sections;
    }

    /**
     * @return list<array{id: string, capability: string, cells: array<string, string>}>
     */
    public static function rows(): array
    {
        return array_merge(...array_map(
            fn (array $section) => $section['rows'],
            self::sections(),
        ));
    }

    public static function cell(RoleName $role, string $rowId): string
    {
        foreach (self::rows() as $row) {
            if ($row['id'] === $rowId) {
                return $row['cells'][$role->value];
            }
        }

        throw new \InvalidArgumentException("Unknown access guide row: {$rowId}");
    }

    /**
     * @param  callable(string): string  $resolver
     * @return array{id: string, capability: string, cells: array<string, string>}
     */
    private static function row(string $id, string $capability, array $grants, callable $resolver): array
    {
        $cells = [];
        foreach (RoleName::cases() as $role) {
            $cells[$role->value] = $resolver($role->value);
        }

        return ['id' => $id, 'capability' => $capability, 'cells' => $cells];
    }

    /**
     * @param  array<string, list<string>>  $grants
     */
    private static function yesWhen(array $grants, string $role, string $permission): string
    {
        return in_array($permission, $grants[$role] ?? [], true) ? 'Yes' : self::EMPTY;
    }

    /**
     * D1 rota rule: Admin, Management and HR edit every team; Supervisors their
     * own team; Staff read-only week table (separate row); others My shifts only.
     *
     * @param  array<string, list<string>>  $grants
     */
    private static function rotaEditCell(array $grants, string $role): string
    {
        $permissions = $grants[$role] ?? [];

        if (in_array(RotaPermissions::MANAGE_ALL, $permissions, true)) {
            return 'Every team';
        }

        if (in_array(RotaPermissions::MANAGE, $permissions, true)) {
            return 'Own team only';
        }

        return self::EMPTY;
    }

    /**
     * @param  array<string, list<string>>  $grants
     */
    private static function teamScopeCell(array $grants, string $role): string
    {
        $permissions = $grants[$role] ?? [];

        if (in_array(AccessMatrix::TEAM_MANAGE, $permissions, true)) {
            return 'Every team';
        }

        if (in_array(AccessMatrix::TEAM_SUPERVISE, $permissions, true)) {
            return 'Own team only';
        }

        return self::EMPTY;
    }
}
