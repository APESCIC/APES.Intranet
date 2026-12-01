<?php

namespace Modules\Hr;

use App\Core\Access\RoleName;

/**
 * Spatie permission names for the HR module (records, onboarding, DBS).
 */
final class HrPermissions
{
    public const ACCESS = 'hr.access';

    public const SPECIAL_CATEGORY_VIEW = 'hr.special_category.view';

    public const APPRAISALS_USE = 'hr.appraisals.use';

    /**
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        return [
            self::ACCESS => 'Open the HR area',
            self::SPECIAL_CATEGORY_VIEW => 'See DBS and health information (special category data, every view audited)',
            self::APPRAISALS_USE => 'Take part in appraisals as a member or manager',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function grants(): array
    {
        $appraisals = [self::APPRAISALS_USE];

        return [
            RoleName::Staff->value => $appraisals,
            RoleName::Supervisor->value => $appraisals,
            RoleName::Management->value => [self::ACCESS, self::SPECIAL_CATEGORY_VIEW, ...$appraisals],
            RoleName::Hr->value => [self::ACCESS, self::SPECIAL_CATEGORY_VIEW, ...$appraisals],
            RoleName::Admin->value => [self::ACCESS, self::SPECIAL_CATEGORY_VIEW, ...$appraisals],
        ];
    }
}
