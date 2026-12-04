<?php

namespace Tests\\Feature;

use App\\Models\\Role;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Schema;
use Tests\\TestCase;

class OuddaDatabaseRequirementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_srs_core_data_entities_and_links_exist(): void
    {
        foreach ([
            'role_user',
            'attachments',
            'asset_inventories',
            'asset_inventory_items',
            'system_settings',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing SRS table: {$table}");
        }

        $this->assertTrue(Schema::hasColumns('users', [
            'phone',
            'account_status',
            'last_login_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('assets', [
            'administrative_status',
            'notes',
            'purchase_currency',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('borrowing_requests', [
            'decision_at',
            'rejection_reason',
        ]));

        $this->assertTrue(Schema::hasColumns('maintenance_records', [
            'result',
            'asset_final_status',
            'cost_currency',
        ]));

        $this->assertTrue(Schema::hasColumns('asset_inspections', [
            'inventory_item_id',
        ]));

        $this->assertTrue(Schema::hasColumns('asset_history', [
            'reference_type',
            'reference_id',
        ]));

        $this->assertTrue(Schema::hasColumns('notifications', [
            'related_type',
            'related_id',
        ]));

        $this->assertTrue(Schema::hasColumn('activity_logs', 'result'));
    }

    public function test_a_user_can_have_multiple_roles(): void
    {
        $user = User::factory()->create();

        $firstRole = Role::create(['name' => 'asset-manager']);
        $secondRole = Role::create(['name' => 'inventory-auditor']);

        $user->roles()->sync([$firstRole->id, $secondRole->id]);

        $this->assertCount(2, $user->fresh()->roles);
        $this->assertTrue($firstRole->fresh()->users->contains($user));
    }

    public function test_serial_number_is_indexed_but_not_forced_unique_without_policy(): void
    {
        $serialIndexes = array_values(array_filter(
            Schema::getIndexes('assets'),
            fn (array $index): bool => ($index['columns'] ?? []) === ['serial_number']
        ));

        $this->assertNotEmpty($serialIndexes);
        $this->assertFalse($serialIndexes[0]['unique']);
    }
}
