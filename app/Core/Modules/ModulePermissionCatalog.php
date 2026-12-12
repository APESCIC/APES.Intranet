<?php

namespace App\Core\Modules;

use App\Core\Access\AccessMatrix;
use Modules\Communications\CommunicationsPermissions;
use Modules\Helpdesk\HelpdeskPermissions;
use Modules\Hiring\HiringPermissions;
use Modules\Hr\HrPermissions;
use Modules\Learning\LearningPermissions;
use Modules\Microsoft365\Microsoft365Permissions;
use Modules\Operations\OperationsPermissions;
use Modules\People\PeoplePermissions;
use Modules\Rota\RotaPermissions;

/**
 * Read-only map of module slug → permission name and description for Admin → Modules.
 */
final class ModulePermissionCatalog
{
    /**
     * @return array<string, string> Permission name => description.
     */
    public static function forSlug(string $slug): array
    {
        $map = self::sources();

        if (! array_key_exists($slug, $map)) {
            return [];
        }

        $permissions = $map[$slug];
        ksort($permissions);

        return $permissions;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function sources(): array
    {
        return [
            'core' => AccessMatrix::permissions(),
            'legal' => array_filter(
                AccessMatrix::permissions(),
                fn (string $name): bool => str_starts_with($name, 'legal.'),
                ARRAY_FILTER_USE_KEY,
            ),
            'agreements' => array_filter(
                AccessMatrix::permissions(),
                fn (string $name): bool => str_starts_with($name, 'legal.'),
                ARRAY_FILTER_USE_KEY,
            ),
            'operations' => OperationsPermissions::permissions(),
            'rota' => RotaPermissions::permissions(),
            'helpdesk' => HelpdeskPermissions::permissions(),
            'hr' => HrPermissions::permissions(),
            'people' => PeoplePermissions::permissions(),
            'communications' => CommunicationsPermissions::permissions(),
            'learning' => LearningPermissions::permissions(),
            'hiring' => HiringPermissions::permissions(),
            'microsoft-365' => Microsoft365Permissions::permissions(),
        ];
    }
}
