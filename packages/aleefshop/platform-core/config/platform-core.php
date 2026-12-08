<?php

return [
    'auth_guard' => env('ALEEFSHOP_PLATFORM_AUTH_GUARD', 'api'),
    'headers' => [
        'tenant_id' => 'X-Tenant-Id',
        'store_id' => 'X-Store-Id',
        'country_code' => 'X-Country-Code',
    ],
    'principal_type' => 'user',
    'super_roles' => ['platform_owner'],
    'tables' => [
        'tenants' => 'am_tenants',
        'memberships' => 'am_tenant_memberships',
        'tenant_store_links' => 'am_tenant_store_links',
        'modules' => 'am_module_registry',
        'module_assignments' => 'am_module_assignments',
        'permissions' => 'am_permissions',
        'role_permissions' => 'am_role_permissions',
        'audit_events' => 'am_audit_events',
        'idempotency_keys' => 'am_idempotency_keys',
        'outbox_events' => 'am_outbox_events',
        'inbox_messages' => 'am_inbox_messages',
    ],
    'module_scope_priority' => ['store' => 40, 'tenant' => 30, 'country' => 20, 'global' => 10],
];
