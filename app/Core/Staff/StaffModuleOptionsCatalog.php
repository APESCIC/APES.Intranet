<?php

namespace App\Core\Staff;

use App\Models\User;
use Modules\Helpdesk\HelpdeskPermissions;
use Modules\Microsoft365\Microsoft365Permissions;
use Modules\Operations\OperationsPermissions;
use Modules\Rota\RotaPermissions;

/**
 * Staff-area module options and settings entries (permission-gated).
 */
final class StaffModuleOptionsCatalog
{
    /**
     * @return array<string, array{
     *     permission: string,
     *     title: string,
     *     intro: string,
     *     items: list<array{label: string, description: string, route: string}>,
     * }>
     */
    public static function areas(): array
    {
        return [
            'rota' => [
                'permission' => RotaPermissions::MANAGE,
                'title' => 'Rota options',
                'intro' => 'Settings for rotas you build and publish.',
                'items' => [
                    [
                        'label' => 'Shift templates',
                        'description' => 'Reusable shift patterns used when you create or copy a draft week.',
                        'route' => 'rota.templates.index',
                    ],
                ],
            ],
            'operations-forms' => [
                'permission' => OperationsPermissions::FORMS_MANAGE,
                'title' => 'Form builder options',
                'intro' => 'Build, publish and export staff forms.',
                'items' => [
                    [
                        'label' => 'Form builder',
                        'description' => 'Create forms, fields and publish them to members.',
                        'route' => 'admin.operations.forms.index',
                    ],
                ],
            ],
            'helpdesk' => [
                'permission' => HelpdeskPermissions::CATEGORIES_MANAGE,
                'title' => 'Help desk options',
                'intro' => 'Topics, queues and routing for the help desk.',
                'items' => [
                    [
                        'label' => 'Topics and routing',
                        'description' => 'Which topic sends tickets to which queue and priority.',
                        'route' => 'admin.helpdesk.categories.index',
                    ],
                ],
            ],
            'microsoft-365' => [
                'permission' => Microsoft365Permissions::MANAGE,
                'title' => 'Microsoft 365 options',
                'intro' => 'Links shown under Apps for staff.',
                'items' => [
                    [
                        'label' => 'Microsoft 365 links',
                        'description' => 'Names, URLs and who can see each link.',
                        'route' => 'admin.m365-links.index',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     permission: string,
     *     title: string,
     *     intro: string,
     *     items: list<array{label: string, description: string, route: string}>,
     * }|null
     */
    public static function area(string $key): ?array
    {
        return self::areas()[$key] ?? null;
    }

    public static function userCanViewArea(?User $user, string $key): bool
    {
        if ($user === null) {
            return false;
        }

        $area = self::area($key);

        return $area !== null && $user->can($area['permission']);
    }
}
