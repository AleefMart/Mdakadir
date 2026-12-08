<?php

namespace AleefShop\PlatformCore\Services;

use AleefShop\PlatformCore\DTO\PlatformContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class PlatformCoreService
{
    public function resolveContext(Request $request): PlatformContext
    {
        $actor = $request->user();
        if (! $actor || ! method_exists($actor, 'getAuthIdentifier')) {
            throw new AccessDeniedHttpException('Authentication is required.');
        }

        $tenantId = filter_var($request->header(config('platform-core.headers.tenant_id')), FILTER_VALIDATE_INT);
        if (! $tenantId || $tenantId < 1) {
            throw new BadRequestHttpException('A valid X-Tenant-Id header is required.');
        }

        $tenant = DB::table(config('platform-core.tables.tenants'))
            ->where('id', $tenantId)->where('status', 'active')->first();

        if (! $tenant) {
            throw new NotFoundHttpException('Active tenant was not found.');
        }

        $country = strtoupper((string) $tenant->country_code);
        if (! preg_match('/^[A-Z]{2}$/', $country)) {
            throw new ServiceUnavailableHttpException(null, 'Tenant ISO-2 country configuration is invalid.');
        }

        $requestedCountry = $request->header(config('platform-core.headers.country_code'));
        if ($requestedCountry !== null && strtoupper(trim((string) $requestedCountry)) !== $country) {
            throw new AccessDeniedHttpException('Country header does not match tenant country.');
        }

        $storeId = null;
        $rawStoreId = $request->header(config('platform-core.headers.store_id'));
        if ($rawStoreId !== null && $rawStoreId !== '') {
            $storeId = filter_var($rawStoreId, FILTER_VALIDATE_INT);
            if (! $storeId || $storeId < 1) {
                throw new BadRequestHttpException('X-Store-Id must be a positive integer.');
            }

            // The foundation owns the stores master. This package only verifies and maps its ID.
            $store = DB::table('stores')->where('id', $storeId)->first(['id', 'country_code']);
            if (! $store) {
                throw new NotFoundHttpException('Store was not found.');
            }

            $storeCountry = strtoupper((string) ($store->country_code ?? ''));
            if ($storeCountry !== '' && $storeCountry !== $country) {
                throw new AccessDeniedHttpException('Store is registered in a different country.');
            }

            $linked = DB::table(config('platform-core.tables.tenant_store_links'))
                ->where('tenant_id', $tenantId)->where('store_id', $storeId)->where('status', 'active')->exists();
            if (! $linked) {
                throw new AccessDeniedHttpException('Store is not linked to this tenant.');
            }
        }

        $principalType = (string) config('platform-core.principal_type', 'user');
        $principalId = (int) $actor->getAuthIdentifier();
        $membership = DB::table(config('platform-core.tables.memberships'))
            ->where('tenant_id', $tenantId)
            ->where('principal_type', $principalType)
            ->where('principal_id', $principalId)
            ->where('status', 'active')
            ->where(function ($q) use ($tenantId, $storeId) {
                $q->where(fn ($s) => $s->where('scope_type', 'tenant')->where('scope_id', (string) $tenantId));
                if ($storeId !== null) {
                    $q->orWhere(fn ($s) => $s->where('scope_type', 'store')->where('scope_id', (string) $storeId));
                }
            })
            ->orderByRaw("CASE WHEN scope_type = 'store' THEN 0 ELSE 1 END")
            ->first();

        if (! $membership) {
            throw new AccessDeniedHttpException('No active membership grants tenant/store access.');
        }

        return new PlatformContext(
            tenantId: (int) $tenant->id,
            tenantPublicId: (string) $tenant->public_id,
            tenantCode: (string) $tenant->code,
            tenantName: (string) $tenant->name,
            countryCode: $country,
            currencyCode: $tenant->currency_code ? strtoupper((string) $tenant->currency_code) : null,
            timezone: $tenant->timezone ? (string) $tenant->timezone : null,
            principalId: $principalId,
            principalType: $principalType,
            roleKey: (string) $membership->role_key,
            storeId: $storeId ? (int) $storeId : null,
        );
    }

    public function visibleModules(PlatformContext $context): array
    {
        $now = now();
        $rows = DB::table(config('platform-core.tables.module_assignments'))
            ->where(function ($q) use ($context) {
                $q->where(fn ($s) => $s->where('scope_type', 'global')->where('scope_id', '*'))
                  ->orWhere(fn ($s) => $s->where('scope_type', 'country')->where('scope_id', $context->countryCode))
                  ->orWhere(fn ($s) => $s->where('scope_type', 'tenant')->where('scope_id', (string) $context->tenantId));
                if ($context->storeId !== null) {
                    $q->orWhere(fn ($s) => $s->where('scope_type', 'store')->where('scope_id', (string) $context->storeId));
                }
            })
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->get()->groupBy('module_code');

        $priority = config('platform-core.module_scope_priority', []);
        return DB::table(config('platform-core.tables.modules'))->where('status', 'active')
            ->orderBy('module_type')->orderBy('module_name')->get()
            ->map(function ($module) use ($rows, $priority) {
                $override = collect($rows->get($module->module_code, []))
                    ->sortByDesc(fn ($row) => $priority[$row->scope_type] ?? 0)->first();
                $enabled = $override ? (bool) $override->is_enabled : (bool) $module->global_enabled;
                if (! $enabled) return null;
                return [
                    'code' => $module->module_code,
                    'name' => $module->module_name,
                    'type' => $module->module_type,
                    'version' => $module->version,
                    'effective_scope' => $override?->scope_type ?? 'global',
                    'configuration' => $override?->configuration ? json_decode($override->configuration, true) : [],
                ];
            })->filter()->values()->all();
    }

    public function hasPermission(string $roleKey, string $permissionCode): bool
    {
        return DB::table(config('platform-core.tables.role_permissions').' as rp')
            ->join(config('platform-core.tables.permissions').' as p', 'p.id', '=', 'rp.permission_id')
            ->where('rp.role_key', $roleKey)->where('p.permission_code', $permissionCode)
            ->where('p.status', 'active')->exists();
    }

    public function recordAudit(
        string $action,
        ?string $subjectType = null,
        int|string|null $subjectId = null,
        ?array $before = null,
        ?array $after = null,
        array $metadata = [],
        ?Request $request = null
    ): int {
        return (int) DB::table(config('platform-core.tables.audit_events'))->insertGetId([
            'event_uuid' => (string) Str::uuid(),
            'actor_type' => $request?->user() ? get_class($request->user()) : 'system',
            'actor_id' => $request?->user()?->getAuthIdentifier(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId !== null ? (string) $subjectId : null,
            'before_state' => $before ? json_encode($before, JSON_THROW_ON_ERROR) : null,
            'after_state' => $after ? json_encode($after, JSON_THROW_ON_ERROR) : null,
            'metadata' => $metadata ? json_encode($metadata, JSON_THROW_ON_ERROR) : null,
            'request_id' => $request?->header('X-Request-Id') ?: (string) Str::uuid(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }

    public function enqueue(
        string $eventName,
        string $aggregateType,
        int|string $aggregateId,
        array $payload,
        int $schemaVersion = 1,
        ?string $correlationId = null,
        ?string $causationId = null
    ): string {
        if (! preg_match('/^[A-Za-z][A-Za-z0-9.]{2,159}$/', $eventName)) {
            throw new \InvalidArgumentException('Invalid domain event name.');
        }

        // Call inside the same DB transaction as the business write to guarantee atomic outbox persistence.
        $eventId = (string) Str::uuid();
        DB::table(config('platform-core.tables.outbox_events'))->insert([
            'event_id' => $eventId,
            'event_name' => $eventName,
            'schema_version' => $schemaVersion,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => (string) $aggregateId,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'correlation_id' => $correlationId,
            'causation_id' => $causationId,
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $eventId;
    }
}
