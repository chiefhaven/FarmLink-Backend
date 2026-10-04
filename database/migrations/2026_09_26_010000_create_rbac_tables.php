<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('group_name')->nullable();
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        $now = now();

        $permissions = [
            ['name' => 'View dashboard', 'slug' => 'view-dashboard', 'group_name' => 'navigation', 'description' => 'Open the main dashboard and overview pages.'],
            ['name' => 'Update profile', 'slug' => 'update-profile', 'group_name' => 'account', 'description' => 'Edit account profile details.'],
            ['name' => 'Manage users', 'slug' => 'manage-users', 'group_name' => 'users', 'description' => 'View users and assign roles.'],
            ['name' => 'Manage roles', 'slug' => 'manage-roles', 'group_name' => 'authorization', 'description' => 'Create and edit roles.'],
            ['name' => 'Manage permissions', 'slug' => 'manage-permissions', 'group_name' => 'authorization', 'description' => 'Create permissions and assign them to roles.'],
            ['name' => 'Manage content', 'slug' => 'manage-content', 'group_name' => 'content', 'description' => 'Maintain core content pages and resources.'],
            ['name' => 'Manage crops', 'slug' => 'manage-crops', 'group_name' => 'content', 'description' => 'Maintain crop records and crop metadata.'],
            ['name' => 'Manage market prices', 'slug' => 'manage-market-prices', 'group_name' => 'content', 'description' => 'Maintain market price records.'],
            ['name' => 'Manage buyer suppliers', 'slug' => 'manage-buyers-suppliers', 'group_name' => 'stakeholders', 'description' => 'Maintain buyer/supplier records.'],
            ['name' => 'Manage financial institutions', 'slug' => 'manage-financial-institutions', 'group_name' => 'stakeholders', 'description' => 'Maintain financial institution records.'],
            ['name' => 'Manage expert questions', 'slug' => 'manage-expert-questions', 'group_name' => 'interactions', 'description' => 'Moderate and answer expert questions.'],
            ['name' => 'Run system tasks', 'slug' => 'run-system-tasks', 'group_name' => 'system', 'description' => 'Run maintenance and operational tasks.'],
        ];

        foreach ($permissions as $permission) {
            DB::table('permissions')->insert([
                ...$permission,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roles = [
            ['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Full access across the platform.', 'is_system' => true],
            ['name' => 'Administrator', 'slug' => 'administrator', 'description' => 'Handle day-to-day moderation and platform administration.', 'is_system' => true],
            ['name' => 'Expert', 'slug' => 'expert', 'description' => 'Answer farming questions and support the knowledge base.', 'is_system' => true],
            ['name' => 'Buyer / Supplier', 'slug' => 'buyer-supplier', 'description' => 'Trade produce and monitor price interactions.', 'is_system' => true],
            ['name' => 'Farmer', 'slug' => 'farmer', 'description' => 'Track crops, pricing, and farm activity.', 'is_system' => true],
            ['name' => 'Member', 'slug' => 'member', 'description' => 'Default authenticated account with read-only access.', 'is_system' => true],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->insert([
                ...$role,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionIds = DB::table('permissions')->pluck('id', 'slug');
        $roleIds = DB::table('roles')->pluck('id', 'slug');

        $rolePermissions = [
            'super-admin' => array_keys($permissionIds->all()),
            'administrator' => [
                'view-dashboard',
                'update-profile',
                'manage-users',
                'manage-roles',
                'manage-permissions',
                'manage-content',
                'manage-buyers-suppliers',
                'manage-expert-questions',
            ],
            'expert' => [
                'view-dashboard',
                'update-profile',
                'manage-expert-questions',
            ],
            'buyer-supplier' => [
                'view-dashboard',
                'update-profile',
                'manage-buyers-suppliers',
                'manage-market-prices',
            ],
            'farmer' => [
                'view-dashboard',
                'update-profile',
                'manage-crops',
                'manage-market-prices',
            ],
            'member' => [
                'view-dashboard',
                'update-profile',
            ],
        ];

        foreach ($rolePermissions as $roleSlug => $permissionSlugs) {
            $roleId = $roleIds[$roleSlug] ?? null;

            if (! $roleId) {
                continue;
            }

            foreach ($permissionSlugs as $permissionSlug) {
                $permissionId = $permissionIds[$permissionSlug] ?? null;

                if (! $permissionId) {
                    continue;
                }

                DB::table('permission_role')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
