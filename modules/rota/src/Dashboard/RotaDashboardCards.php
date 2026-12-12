<?php

namespace Modules\Rota\Dashboard;

use App\Core\Dashboard\DashboardCardContributor;
use App\Core\Modules\BelongsToModule;
use App\Models\User;
use Modules\Rota\Models\Shift;

final class RotaDashboardCards implements BelongsToModule, DashboardCardContributor
{
    public function moduleSlug(): string
    {
        return 'rota';
    }

    public function cards(User $user): array
    {
        $next = Shift::query()
            ->published()
            ->with('site')
            ->where('user_id', $user->getKey())
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->first();

        if ($next === null) {
            return [];
        }

        return [[
            'key' => 'next-shift',
            'title' => 'Your next shift',
            'body' => $next->label().' at '.$next->site->name.'.',
            'href' => route('rota.index'),
        ]];
    }
}
