<?php

namespace Modules\Rota;

use App\Core\Modules\ModuleGuards;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Rota\Console\PruneRetained;
use Modules\Rota\Dashboard\RotaAdminDashboardCards;
use Modules\Rota\Dashboard\RotaDashboardCards;
use Modules\Rota\Navigation\RotaMenuContributor;

class RotaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RotaMenuContributor::class);
        $this->app->tag([RotaMenuContributor::class], 'intranet.menu');
        $this->app->singleton(RotaDashboardCards::class);
        $this->app->tag([RotaDashboardCards::class], 'intranet.dashboard');
        $this->app->singleton(RotaAdminDashboardCards::class);
        $this->app->tag([RotaAdminDashboardCards::class], 'intranet.admin-dashboard');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'rota');
        $componentsPath = __DIR__.'/../resources/views/components';
        if (is_dir($componentsPath)) {
            Blade::anonymousComponentPath($componentsPath, 'rota');
        }
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->commands([PruneRetained::class]);

        Schedule::command('rota:prune-retained')
            ->dailyAt('03:55')
            ->withoutOverlapping()
            ->when(ModuleGuards::whenEnabled('rota'));
    }
}
