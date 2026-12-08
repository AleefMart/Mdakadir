<?php

namespace AleefShop\PlatformCore\Http\Middleware;

use AleefShop\PlatformCore\Services\PlatformCoreService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePlatformPermission
{
    public function __construct(private readonly PlatformCoreService $core)
    {
    }

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $context = $request->attributes->get('aleefshop.platform_context');
        if (! $context) abort(500, 'ResolvePlatformContext must run before permission checks.');

        if (in_array($context->roleKey, config('platform-core.super_roles', []), true)) {
            return $next($request);
        }

        if (! $this->core->hasPermission($context->roleKey, $permission)) {
            abort(403, 'Missing platform permission: '.$permission);
        }

        return $next($request);
    }
}
