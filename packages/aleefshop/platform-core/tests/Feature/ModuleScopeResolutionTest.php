<?php

namespace AleefShop\PlatformCore\Tests\Feature;

use AleefShop\PlatformCore\DTO\PlatformContext;
use AleefShop\PlatformCore\Services\PlatformCoreService;
use AleefShop\PlatformCore\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModuleScopeResolutionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('am_module_registry', function (Blueprint $table): void {
            $table->id();
            $table->string('module_code');
            $table->string('module_name');
            $table->string('module_type');
            $table->string('version');
            $table->string('status');
            $table->boolean('global_enabled')->default(false);
        });
        Schema::create('am_module_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('module_code');
            $table->string('scope_type');
            $table->string('scope_id');
            $table->boolean('is_enabled');
            $table->json('configuration')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
        });

        DB::table('am_module_registry')->insert([
            'module_code' => 'grocery',
            'module_name' => 'Grocery ERP',
            'module_type' => 'erp',
            'version' => '1.0.0',
            'status' => 'active',
            'global_enabled' => true,
        ]);

        DB::table('am_module_assignments')->insert([
            ['module_code' => 'grocery', 'scope_type' => 'country', 'scope_id' => 'AE', 'is_enabled' => true],
            ['module_code' => 'grocery', 'scope_type' => 'tenant', 'scope_id' => '7', 'is_enabled' => true],
            ['module_code' => 'grocery', 'scope_type' => 'store', 'scope_id' => '31', 'is_enabled' => false],
        ]);
    }

    public function test_store_override_has_precedence_over_tenant_country_and_global(): void
    {
        $context = new PlatformContext(
            tenantId: 7,
            tenantPublicId: '00000000-0000-4000-8000-000000000007',
            tenantCode: 'AE-STORE-GROUP',
            tenantName: 'UAE Store Group',
            countryCode: 'AE',
            currencyCode: 'AED',
            timezone: 'Asia/Dubai',
            principalId: 55,
            principalType: 'user',
            roleKey: 'tenant_owner',
            storeId: 31,
        );

        $modules = app(PlatformCoreService::class)->visibleModules($context);

        $this->assertSame([], $modules);
    }
}
