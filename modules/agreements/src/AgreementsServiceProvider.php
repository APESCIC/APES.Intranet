<?php

namespace Modules\Agreements;

use Illuminate\Support\ServiceProvider;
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
    }
}
