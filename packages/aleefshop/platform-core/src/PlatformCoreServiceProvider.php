<?php

namespace AleefShop\PlatformCore;

use AleefShop\PlatformCore\Http\Middleware\IdempotencyKey;
use AleefShop\PlatformCore\Http\Middleware\RequirePlatformPermission;
use Illuminate\Support\ServiceProvider;

class PlatformCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/platform-core.php', 'platform-core');
        $this->app->singleton(Services\PlatformCoreService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->app['router']->aliasMiddleware('platform.permission', RequirePlatformPermission::class);
        $this->app['router']->aliasMiddleware('platform.idempotency', IdempotencyKey::class);
        $this->publishes([
            __DIR__.'/../config/platform-core.php' => config_path('platform-core.php'),
        ], 'aleefshop-platform-core-config');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
    }
}
