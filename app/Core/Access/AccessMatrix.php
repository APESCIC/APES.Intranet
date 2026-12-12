<?php

namespace App\Core\Access;

/**
 * Core roles and base permissions. Modules add their own permissions when
 * they are built, and grant them to admin in their own seeders.
 */
final class AccessMatrix
{
    public const INTRANET_ACCESS = 'intranet.access';

    public const TEAM_SUPERVISE = 'team.supervise';

    public const TEAM_MANAGE = 'team.manage';

    public const LEGAL_ACCESS = 'legal.access';

    public const LEGAL_PAGES_MANAGE = 'legal.pages.manage';

    public const STUDENT_AREA = 'student.area';

    public const ADMIN_ROLES_VIEW = 'admin.roles.view';

    public const ADMIN_AUDIT_VIEW = 'admin.audit.view';

    public const ADMIN_SYSTEM_VIEW = 'admin.system.view';

    public const ADMIN_MODULES_MANAGE = 'admin.modules.manage';

    public const ACCESS_REVIEW_VIEW = 'admin.access_review.view';

    public const ORGANISATION_MANAGE = 'organisation.manage';

    /**
     * @return array<string, string> Permission name => description.
     */
    public static function permissions(): array
    {
        return [
            self::INTRANET_ACCESS => 'Use the intranet',
            self::TEAM_SUPERVISE => 'Oversee their own team: view it and approve its shifts, swaps and timesheets',
            self::TEAM_MANAGE => 'Manage a team, rota or group of people',
            self::LEGAL_ACCESS => 'Open the agreements and legal area',
            self::LEGAL_PAGES_MANAGE => 'Draft, publish and manage legal pages and footer links',
            self::STUDENT_AREA => 'Use the student area',
            self::ADMIN_ROLES_VIEW => 'View roles and permissions',
            self::ADMIN_AUDIT_VIEW => 'View the audit log',
            self::ADMIN_SYSTEM_VIEW => 'View system status, push delivery counts and send a test email',
            self::ADMIN_MODULES_MANAGE => 'View, enable and disable modules (administration only)',
            self::ACCESS_REVIEW_VIEW => 'Run the quarterly group membership and access review',
            self::ORGANISATION_MANAGE => 'Manage organisation units and membership',
        ];
    }

    /**
     * @return array<string, list<string>> Role name => permission names.
     */
    public static function grants(): array
    {
        return [
            RoleName::Staff->value => [self::INTRANET_ACCESS],
            RoleName::Volunteer->value => [self::INTRANET_ACCESS],
            RoleName::Student->value => [self::INTRANET_ACCESS, self::STUDENT_AREA],
            RoleName::Supervisor->value => [self::INTRANET_ACCESS, self::TEAM_SUPERVISE],
            RoleName::Management->value => [self::INTRANET_ACCESS, self::TEAM_SUPERVISE, self::TEAM_MANAGE],
            RoleName::Hr->value => [self::INTRANET_ACCESS, self::ACCESS_REVIEW_VIEW],
            RoleName::Legal->value => [self::INTRANET_ACCESS, self::LEGAL_ACCESS, self::LEGAL_PAGES_MANAGE],
            RoleName::It->value => [self::INTRANET_ACCESS],
            RoleName::Admin->value => array_keys(self::permissions()),
        ];
    }

    /**
     * The approved matrix (5 Nov 2026): one gate per row. Modules call these
     * gates rather than checking roles.
     *
     * @return array<string, string> Gate ability => what it protects.
     */
    public static function rows(): array
    {
        return [
            'viewTeamRota' => 'A team rota: own team for supervisors, every team for management and admin',
            'approveTeamSwap' => 'Approving shift swaps: own team, or every team for management and admin',
            'approveTeamTimesheet' => 'Approving timesheets: own team, or every team for management and admin',
            'viewTeamChecklist' => 'Team checklists: own team, or every team for management and admin',
            'approveStudentHours' => 'Student hours: own team, or every team for management and admin',
            'useStudentArea' => 'The student area: students and admin',
            'viewHrRecord' => 'HR records: HR, management and admin, with a fresh sign-in',
            'viewSpecialCategory' => 'DBS and health data: HR, management and admin, every view audited',
            'viewLegalRecord' => 'Agreements and legal records: legal and admin, with a fresh sign-in',
        ];
    }
}
