<?php

namespace Modules\Hiring;

use Illuminate\Support\ServiceProvider;
use Modules\Hiring\Navigation\HiringMenuContributor;

class HiringServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/hiring.php', 'hiring');
        $this->app->singleton(HiringMenuContributor::class);
        $this->app->tag([HiringMenuContributor::class], 'intranet.menu');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'hiring');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
