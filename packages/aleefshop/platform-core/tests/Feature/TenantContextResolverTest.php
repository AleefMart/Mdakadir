<?php

namespace AleefShop\PlatformCore\Tests\Feature;

use AleefShop\PlatformCore\Services\PlatformCoreService;
use AleefShop\PlatformCore\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TenantContextResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('am_tenants', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 36);
            $table->string('code');
            $table->string('name');
            $table->char('country_code', 2);
            $table->char('currency_code', 3)->nullable();
            $table->string('timezone')->nullable();
            $table->string('status');
        });
        Schema::create('am_tenant_memberships', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('principal_type');
            $table->unsignedBigInteger('principal_id');
            $table->string('scope_type');
            $table->string('scope_id');
            $table->string('role_key');
            $table->string('status');
        });
        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->string('country_code')->nullable();
        });
        Schema::create('am_tenant_store_links', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('store_id');
            $table->string('status');
        });

        DB::table('am_tenants')->insert([
            'id' => 7,
            'public_id' => '00000000-0000-4000-8000-000000000007',
            'code' => 'AE-STORE-GROUP',
            'name' => 'UAE Store Group',
            'country_code' => 'AE',
            'currency_code' => 'AED',
            'timezone' => 'Asia/Dubai',
            'status' => 'active',
        ]);
        DB::table('am_tenant_memberships')->insert([
            'tenant_id' => 7,
            'principal_type' => 'user',
            'principal_id' => 55,
            'scope_type' => 'tenant',
            'scope_id' => '7',
            'role_key' => 'tenant_owner',
            'status' => 'active',
        ]);
    }

    private function requestFor(string $country = 'AE'): Request
    {
        $request = Request::create('/api/v1/platform/context', 'GET', [], [], [], [
            'HTTP_X_TENANT_ID' => '7',
            'HTTP_X_COUNTRY_CODE' => $country,
        ]);
        $request->setUserResolver(fn () => new class {
            public function getAuthIdentifier(): int { return 55; }
        });
        return $request;
    }

    public function test_resolves_active_membership_and_tenant_context(): void
    {
        $context = app(PlatformCoreService::class)->resolveContext($this->requestFor());

        $this->assertSame(7, $context->tenantId);
        $this->assertSame('AE', $context->countryCode);
        $this->assertSame('tenant_owner', $context->roleKey);
        $this->assertSame('AED', $context->currencyCode);
    }

    public function test_rejects_country_mismatch(): void
    {
        $this->expectException(AccessDeniedHttpException::class);
        app(PlatformCoreService::class)->resolveContext($this->requestFor('BD'));
    }
}
