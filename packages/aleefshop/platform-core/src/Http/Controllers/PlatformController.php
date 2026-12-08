<?php

namespace AleefShop\PlatformCore\Http\Controllers;

use AleefShop\PlatformCore\Services\PlatformCoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlatformController
{
    public function context(Request $request, PlatformCoreService $core): JsonResponse
    {
        $context = $request->attributes->get('aleefshop.platform_context');

        return response()->json([
            'data' => [
                'context' => $context->toArray(),
                'available_modules' => $core->visibleModules($context),
            ],
            'meta' => ['api_version' => 'v1', 'request_id' => $request->header('X-Request-Id')],
        ]);
    }

    public function modules(Request $request, PlatformCoreService $core): JsonResponse
    {
        $modules = $core->visibleModules($request->attributes->get('aleefshop.platform_context'));

        return response()->json([
            'data' => $modules,
            'meta' => ['api_version' => 'v1', 'count' => count($modules)],
        ]);
    }
}
