<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('am_tenants')) {
            Schema::create('am_tenants', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->char('public_id', 36)->unique();
                $table->string('code', 64)->unique();
                $table->string('name', 160);
                $table->string('tenant_type', 32)->default('business');
                $table->char('country_code', 2)->index();
                $table->char('currency_code', 3)->nullable();
                $table->string('timezone', 64)->nullable();
                $table->string('status', 24)->default('draft')->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('am_tenant_memberships')) {
            Schema::create('am_tenant_memberships', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tenant_id');
                $table->string('principal_type', 32)->default('user');
                $table->unsignedBigInteger('principal_id');
                $table->string('scope_type', 24)->default('tenant');
                $table->string('scope_id', 100);
                $table->string('role_key', 80);
                $table->string('status', 24)->default('active');
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->unique(['tenant_id', 'principal_type', 'principal_id', 'scope_type', 'scope_id'], 'am_membership_scope_unique');
                $table->index(['principal_type', 'principal_id', 'status'], 'am_membership_actor_idx');
                $table->index(['tenant_id', 'role_key', 'status'], 'am_membership_role_idx');
            });
        }

        if (! Schema::hasTable('am_tenant_store_links')) {
            Schema::create('am_tenant_store_links', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('store_id')->unique();
                $table->string('link_type', 24)->default('operating_store');
                $table->string('status', 24)->default('active');
                $table->timestamps();
                $table->unique(['tenant_id', 'store_id'], 'am_tenant_store_unique');
                $table->index(['tenant_id', 'status'], 'am_tenant_store_status_idx');
            });
        }

        if (! Schema::hasTable('am_module_registry')) {
            Schema::create('am_module_registry', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('module_code', 100)->unique();
                $table->string('module_name', 160);
                $table->string('module_type', 40);
                $table->string('version', 32)->default('1.0.0');
                $table->string('status', 24)->default('draft')->index();
                $table->boolean('global_enabled')->default(false);
                $table->json('dependencies')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('am_module_assignments')) {
            Schema::create('am_module_assignments', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('module_code', 100);
                $table->string('scope_type', 24);
                $table->string('scope_id', 100);
                $table->boolean('is_enabled')->default(false);
                $table->json('configuration')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();
                $table->unique(['module_code', 'scope_type', 'scope_id'], 'am_module_scope_unique');
                $table->index(['scope_type', 'scope_id', 'is_enabled'], 'am_module_scope_status_idx');
                $table->index(['module_code', 'starts_at', 'ends_at'], 'am_module_effective_idx');
            });
        }

        if (! Schema::hasTable('am_permissions')) {
            Schema::create('am_permissions', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('permission_code', 120)->unique();
                $table->string('description', 190)->nullable();
                $table->string('status', 24)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('am_role_permissions')) {
            Schema::create('am_role_permissions', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('role_key', 80);
                $table->unsignedBigInteger('permission_id');
                $table->timestamps();
                $table->unique(['role_key', 'permission_id'], 'am_role_permission_unique');
                $table->index('permission_id', 'am_role_permission_permission_idx');
            });
        }

        if (! Schema::hasTable('am_audit_events')) {
            Schema::create('am_audit_events', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->char('event_uuid', 36)->unique();
                $table->string('actor_type', 100)->nullable();
                $table->string('actor_id', 100)->nullable();
                $table->string('action', 120);
                $table->string('subject_type', 120)->nullable();
                $table->string('subject_id', 100)->nullable();
                $table->json('before_state')->nullable();
                $table->json('after_state')->nullable();
                $table->json('metadata')->nullable();
                $table->string('request_id', 100)->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['subject_type', 'subject_id'], 'am_audit_subject_idx');
                $table->index(['actor_type', 'actor_id', 'created_at'], 'am_audit_actor_idx');
                $table->index(['action', 'created_at'], 'am_audit_action_idx');
            });
        }

        if (! Schema::hasTable('am_idempotency_keys')) {
            Schema::create('am_idempotency_keys', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->char('key_hash', 64)->unique();
                $table->string('actor_type', 100);
                $table->string('actor_id', 100);
                $table->string('operation', 160);
                $table->char('request_hash', 64);
                $table->string('status', 24)->default('processing');
                $table->unsignedSmallInteger('response_status')->nullable();
                $table->longText('response_body')->nullable();
                $table->timestamp('expires_at')->index();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'expires_at'], 'am_idempotency_cleanup_idx');
            });
        }

        if (! Schema::hasTable('am_outbox_events')) {
            Schema::create('am_outbox_events', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->char('event_id', 36)->unique();
                $table->string('event_name', 160);
                $table->unsignedSmallInteger('schema_version')->default(1);
                $table->string('aggregate_type', 100);
                $table->string('aggregate_id', 100);
                $table->json('payload');
                $table->string('correlation_id', 100)->nullable();
                $table->string('causation_id', 100)->nullable();
                $table->string('status', 24)->default('pending')->index();
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('available_at')->index();
                $table->timestamp('occurred_at');
                $table->timestamp('published_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
                $table->index(['aggregate_type', 'aggregate_id'], 'am_outbox_aggregate_idx');
                $table->index(['status', 'available_at'], 'am_outbox_dispatch_idx');
            });
        }

        if (! Schema::hasTable('am_inbox_messages')) {
            Schema::create('am_inbox_messages', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('consumer', 120);
                $table->char('event_id', 36);
                $table->string('status', 24)->default('received');
                $table->timestamp('processed_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
                $table->unique(['consumer', 'event_id'], 'am_inbox_consumer_event_unique');
                $table->index(['consumer', 'status'], 'am_inbox_consumer_status_idx');
            });
        }
    }

    public function down(): void
    {
        // Deliberately non-destructive: tenant mappings, audit evidence and integration
        // events must not be deleted by an ordinary rollback. Reset only a disposable DB.
    }
};
