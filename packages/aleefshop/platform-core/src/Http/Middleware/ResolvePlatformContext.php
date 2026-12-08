<?php

namespace AleefShop\PlatformCore\Http\Middleware;

use AleefShop\PlatformCore\Services\PlatformCoreService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolvePlatformContext
{
    public function __construct(private readonly PlatformCoreService $core)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('aleefshop.platform_context', $this->core->resolveContext($request));
        return $next($request);
    }
}
