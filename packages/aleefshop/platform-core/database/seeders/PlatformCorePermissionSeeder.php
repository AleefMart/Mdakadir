<?php

namespace AleefShop\PlatformCore\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlatformCorePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'platform.context.read' => 'Read active tenant and country context.',
            'platform.modules.read' => 'Read modules enabled for active scope.',
            'platform.tenants.manage' => 'Manage tenant configuration and memberships.',
            'platform.modules.manage' => 'Manage module registry and scope assignments.',
            'platform.audit.read' => 'Read platform audit events.',
        ];

        foreach ($permissions as $code => $description) {
            DB::table('am_permissions')->updateOrInsert(
                ['permission_code' => $code],
                ['description' => $description, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $readIds = DB::table('am_permissions')
            ->whereIn('permission_code', ['platform.context.read', 'platform.modules.read'])->pluck('id');
        foreach (['tenant_owner', 'tenant_admin', 'tenant_manager'] as $role) {
            foreach ($readIds as $permissionId) {
                DB::table('am_role_permissions')->updateOrInsert(
                    ['role_key' => $role, 'permission_id' => $permissionId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        foreach (DB::table('am_permissions')->pluck('id') as $permissionId) {
            DB::table('am_role_permissions')->updateOrInsert(
                ['role_key' => 'platform_owner', 'permission_id' => $permissionId],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
