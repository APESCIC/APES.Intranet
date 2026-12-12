<?php

namespace Modules\Rota;

use App\Core\Access\RoleName;

final class RotaPermissions
{
    public const VIEW = 'rota.view';

    public const MANAGE = 'rota.manage';

    public const MANAGE_ALL = 'rota.manage_all';

    /**
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        return [
            self::VIEW => 'Open the person-by-day rota week table for every active team (read only)',
            self::MANAGE => 'Build and publish rotas and shift templates: own team for supervisors, every team when paired with manage all',
            self::MANAGE_ALL => 'Build and publish rotas for every active team (with rota manage)',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function grants(): array
    {
        return [
            RoleName::Staff->value => [self::VIEW],
            RoleName::Supervisor->value => [self::MANAGE],
            RoleName::Management->value => [self::MANAGE, self::MANAGE_ALL],
            RoleName::Hr->value => [self::MANAGE, self::MANAGE_ALL],
            RoleName::Admin->value => array_keys(self::permissions()),
        ];
    }
}
