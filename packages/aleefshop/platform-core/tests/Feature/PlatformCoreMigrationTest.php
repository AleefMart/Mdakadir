<?php

namespace AleefShop\PlatformCore\Tests\Feature;

use AleefShop\PlatformCore\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;

class PlatformCoreMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--force' => true]);
    }

    public function test_namespaced_platform_tables_are_created(): void
    {
        foreach ([
            'am_tenants', 'am_tenant_memberships', 'am_tenant_store_links',
            'am_module_registry', 'am_module_assignments', 'am_permissions',
            'am_role_permissions', 'am_audit_events', 'am_idempotency_keys',
            'am_outbox_events', 'am_inbox_messages',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table.' must exist');
        }
    }

    public function test_tenant_code_has_a_unique_constraint(): void
    {
        $base = [
            'name' => 'Tenant One',
            'country_code' => 'AE',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        DB::table('am_tenants')->insert($base + [
            'public_id' => '00000000-0000-4000-8000-000000000001',
            'code' => 'AE-ONE',
        ]);

        $this->expectException(QueryException::class);
        DB::table('am_tenants')->insert($base + [
            'public_id' => '00000000-0000-4000-8000-000000000002',
            'code' => 'AE-ONE',
        ]);
    }
}
