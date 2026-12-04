<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep the existing single-role column during the transition and
        // backfill it into the new many-to-many relationship.
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['role_id', 'user_id']);
            $table->index('user_id', 'role_user_user_index');
        });

        DB::table('users')
            ->whereNotNull('role_id')
            ->orderBy('id')
            ->chunkById(500, function ($users): void {
                $now = now();
                $assignments = [];

                foreach ($users as $user) {
                    $assignments[] = [
                        'role_id' => $user->role_id,
                        'user_id' => $user->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($assignments !== []) {
                    DB::table('role_user')->insertOrIgnore($assignments);
                }
            });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 50)->nullable();
            $table->string('account_status', 50)->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->softDeletes();
            $table->index('account_status', 'users_account_status_index');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->string('administrative_status', 100)->nullable();
            $table->text('notes')->nullable();
            // A nullable ISO currency code records the currency without
            // imposing a single-currency or multi-currency policy.
            $table->char('purchase_currency', 3)->nullable();
            $table->softDeletes();
            $table->index(
                ['status', 'category_id'],
                'assets_status_category_index'
            );
            $table->index(
                ['location_id', 'status'],
                'assets_location_status_index'
            );
        });

        // DR-032 makes serial-number uniqueness conditional on institutional
        // policy. The existing unconditional UNIQUE constraint is therefore
        // replaced by a normal lookup index until that policy is approved.
        $serialIndexes = Schema::getIndexes('assets');
        foreach ($serialIndexes as $index) {
            if (($index['unique'] ?? false) === true
                && ($index['columns'] ?? []) === ['serial_number']) {
                Schema::table('assets', function (Blueprint $table) use ($index) {
                    $table->dropUnique($index['name']);
                });
            }
        }

        $serialIndexes = Schema::getIndexes('assets');
        $hasSerialLookupIndex = collect($serialIndexes)->contains(
            fn (array $index): bool => ($index['columns'] ?? []) === ['serial_number']
        );

        if (!$hasSerialLookupIndex) {
            Schema::table('assets', function (Blueprint $table) {
                $table->index('serial_number', 'assets_serial_number_lookup_index');
            });
        }

        Schema::table('asset_categories', function (Blueprint $table) {
            $table->string('status', 50)->default('active');
            $table->softDeletes();
        });

        Schema::table('asset_locations', function (Blueprint $table) {
            $table->string('status', 50)->default('active');
            $table->softDeletes();
        });

        Schema::table('borrowing_requests', function (Blueprint $table) {
            $table->timestamp('decision_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->softDeletes();
            $table->index(
                ['status', 'due_date'],
                'borrowing_requests_status_due_index'
            );
        });

        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->unsignedBigInteger('request_id')->nullable()->change();
            $table->softDeletes();
            $table->index(
                ['status', 'due_at'],
                'borrowing_records_status_due_index'
            );
        });

        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->string('problem_type', 150)->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->index(
                ['status', 'priority'],
                'maintenance_requests_status_priority_index'
            );
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->text('result')->nullable();
            $table->string('asset_final_status', 100)->nullable();
            $table->char('cost_currency', 3)->nullable();
            $table->softDeletes();
        });

        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->softDeletes();
            $table->index(
                ['asset_id', 'inspected_at'],
                'asset_inspections_asset_date_index'
            );
        });

        Schema::table('asset_history', function (Blueprint $table) {
            $table->nullableMorphs('reference');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->nullableMorphs('related');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->text('result')->nullable();
        });

        // DR-014 / DR-027: metadata is stored separately from file content.
        // The disk and path identify the configured storage backend without
        // selecting local or external storage for the project.
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->string('original_name');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('storage_disk', 100);
            $table->text('storage_path');
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('status', 50)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->index('uploaded_by', 'attachments_uploaded_by_index');
        });

        // DR-015 / DR-028: one inventory item represents an expected asset
        // (found or missing), or an unregistered asset discovered on site.
        Schema::create('asset_inventories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('location_id')
                ->constrained('asset_locations');
            $table->foreignId('responsible_user_id')
                ->constrained('users');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 50);
            $table->text('notes')->nullable();
            $table->text('results')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(
                ['location_id', 'status'],
                'asset_inventories_location_status_index'
            );
        });

        Schema::create('asset_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')
                ->constrained('asset_inventories')
                ->cascadeOnDelete();
            $table->foreignId('asset_id')
                ->nullable()
                ->constrained('assets')
                ->nullOnDelete();
            $table->string('status', 50);
            $table->text('discovered_asset_description')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['inventory_id', 'asset_id'],
                'asset_inventory_asset_unique'
            );
            $table->index(
                ['inventory_id', 'status'],
                'asset_inventory_items_status_index'
            );
        });

        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->foreignId('inventory_item_id')
                ->nullable()
                ->constrained('asset_inventory_items')
                ->nullOnDelete();
        });

        // DR-016: key/value settings keep the SRS settings extensible and do
        // not assume fixed values for policies that still need approval.
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('group', 100)->default('general');
            $table->longText('value')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index('group', 'system_settings_group_index');
        });
    }

    public function down(): void
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->dropForeign(['inventory_item_id']);
            $table->dropColumn('inventory_item_id');
        });

        Schema::dropIfExists('asset_inventory_items');
        Schema::dropIfExists('asset_inventories');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('role_user');

        Schema::table('asset_history', function (Blueprint $table) {
            $table->dropMorphs('reference');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropMorphs('related');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn('result');
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'result',
                'asset_final_status',
                'cost_currency',
            ]);
        });

        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex('maintenance_requests_status_priority_index');
            $table->dropColumn(['problem_type', 'notes']);
        });

        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex('asset_inspections_asset_date_index');
        });

        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex('borrowing_records_status_due_index');
            $table->unsignedBigInteger('request_id')->nullable(false)->change();
        });

        Schema::table('borrowing_requests', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex('borrowing_requests_status_due_index');
            $table->dropColumn(['decision_at', 'rejection_reason']);
        });

        Schema::table('asset_locations', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('status');
        });

        Schema::table('asset_categories', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('status');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex('assets_status_category_index');
            $table->dropIndex('assets_location_status_index');
            $table->dropColumn([
                'administrative_status',
                'notes',
                'purchase_currency',
            ]);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex('assets_serial_number_lookup_index');
            $table->unique('serial_number');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex('users_account_status_index');
            $table->dropColumn([
                'phone',
                'account_status',
                'last_login_at',
            ]);
        });
    }
};
