<?php

use AleefShop\PlatformCore\Http\Controllers\PlatformController;
use AleefShop\PlatformCore\Http\Middleware\ResolvePlatformContext;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/platform')
    ->middleware([
        'api',
        'auth:'.config('platform-core.auth_guard', 'api'),
        ResolvePlatformContext::class,
    ])
    ->group(function (): void {
        Route::get('/context', [PlatformController::class, 'context'])
            ->middleware('platform.permission:platform.context.read')
            ->name('aleefshop.platform.context');

        Route::get('/modules', [PlatformController::class, 'modules'])
            ->middleware('platform.permission:platform.modules.read')
            ->name('aleefshop.platform.modules');
    });
