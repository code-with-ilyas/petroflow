<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 (Sahulaten): purchase returns, in-app notifications and
 * the backup.manage permission (Business Owner + Super Admin).
 * Resumable / idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('purchase_returns')) {
            Schema::create('purchase_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('station_id')->constrained()->cascadeOnDelete();
                $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('return_no')->unique();
                $table->decimal('quantity', 14, 2);
                $table->decimal('rate', 14, 4);
                $table->decimal('total_amount', 14, 2);
                $table->string('reason')->nullable();
                $table->timestamp('returned_at');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['tenant_id', 'station_id'], 'purchase_returns_tenant_station_idx');
            });
        }

        if (! Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('type', 50);
                $table->string('title');
                $table->string('message');
                $table->string('action_url')->nullable();
                $table->string('dedupe_key')->unique();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'read_at'], 'user_notifications_user_read_idx');
            });
        }

        // backup.manage permission for existing installs.
        $permissionId = DB::table('permissions')
            ->where('name', 'backup.manage')->where('guard_name', 'web')->value('id');
        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => 'backup.manage', 'guard_name' => 'web',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $roleIds = DB::table('roles')
            ->whereIn('name', ['Super Admin', 'Business Owner'])
            ->where('guard_name', 'web')->pluck('id');
        foreach ($roleIds as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permissionId, 'role_id' => $roleId,
            ]);
        }

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('purchase_returns');
    }
};
