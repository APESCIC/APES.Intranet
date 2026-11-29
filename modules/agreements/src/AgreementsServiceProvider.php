<?php

namespace Modules\Agreements;

use App\Core\Modules\ModuleGuards;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Agreements\Console\RemindAgreementExpiry;
use Modules\Agreements\Console\RemindLegalRecordExpiry;
use Modules\Agreements\Navigation\AgreementsMenuContributor;

class AgreementsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agreements.php', 'agreements');
        $this->app->singleton(AgreementsMenuContributor::class);
        $this->app->tag([AgreementsMenuContributor::class], 'intranet.menu');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'agreements');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->commands([
            RemindLegalRecordExpiry::class,
            RemindAgreementExpiry::class,
        ]);

        Schedule::command('agreements:remind-legal-expiry')
            ->dailyAt('09:20')
            ->withoutOverlapping()
            ->when(ModuleGuards::whenEnabled('agreements'));

        Schedule::command('agreements:remind-expiry')
            ->dailyAt('09:25')
            ->withoutOverlapping()
            ->when(ModuleGuards::whenEnabled('agreements'));
    }
}
