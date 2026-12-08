# AleefShop Platform Core — Laravel Package

This is the first executable S1 package, isolated from the legacy application until compatibility and staging gates pass.

## Included
- Tenant registry, authenticated-user membership and mapping to existing legacy store IDs.
- Server-side tenant/country/store context resolution with membership and country checks.
- Scoped module registry with global → country → tenant → store overrides.
- Role/permission middleware.
- Append-only audit event writer and transactional outbox writer.
- Idempotency middleware for future mutation APIs.
- Versioned read APIs for context and available modules.
- Namespaced migrations, permission seeder and focused feature tests.

## Install into the foundation only on an integration branch
Copy this package into the foundation application at `packages/aleefshop/platform-core`. Add a Composer path repository and requirement to the Laravel foundation root:

```json
{
  "repositories": [{
    "type": "path",
    "url": "packages/aleefshop/platform-core",
    "options": {"symlink": false}
  }],
  "require": {"aleefshop/platform-core": "dev-main"}
}
```

Perform a reviewed Composer lock update; do not install directly on production. Publish config if needed, inspect migration SQL, back up staging, run `php artisan migrate --pretend`, then apply only to a disposable/staging database after review. Seed permission rows with:

```bash
php artisan db:seed --class="AleefShop\\PlatformCore\\Database\\Seeders\\PlatformCorePermissionSeeder"
```

## API
Both read-only routes require the configured API auth guard, active membership and permission:
- `GET /api/v1/platform/context`
- `GET /api/v1/platform/modules`

Headers:
- `X-Tenant-Id` required.
- `X-Store-Id` optional; must be a valid existing legacy `stores.id` mapped to the tenant.
- `X-Country-Code` optional; if supplied it must equal the tenant's ISO-3166 alpha-2 country code.

Headers select context, not permission. The backend validates tenant status, membership, store link, country and role permission on every request.

## Deliberate non-duplication
The package does not create or replace existing country, zone, module, store, user, vendor, product, order, payment, wallet, accounting or ERP master tables. Tenant metadata is additive and maps to existing store IDs.

## Current limitations
- Not yet installed into the foundation Laravel application.
- No tenant/store records are seeded automatically.
- Only authenticated user principals are supported; admin/vendor/rider adapters are next.
- Admin UI and audited tenant/module management endpoints are not included in this first read-only API increment.
- Idempotency middleware is provided but is not attached to legacy financial endpoints.
- Outbox event writer is provided; dispatcher/consumer worker is a subsequent integration increment.
- Composer install, PHP lint, PHPUnit, MariaDB migration and Passport end-to-end regression must pass before production use.
- Migration rollback is intentionally non-destructive; reset only disposable databases by explicit procedure.
