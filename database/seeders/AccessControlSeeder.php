<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'مدير النظام',
            'مدير المؤسسة',
            'مدير الأصول',
            'أمين المستودع',
            'مسؤول الاعتماد',
            'فني الصيانة',
            'الموظف / المستعير',
            'المراجع',
        ];

        $permissions = [
            'ACCOUNT_VIEW', 'ACCOUNT_CREATE', 'ACCOUNT_UPDATE', 'ACCOUNT_ACTIVATE',
            'ACCOUNT_DEACTIVATE', 'ACCOUNTRESETPASSWORD', 'ACCOUNTASSIGNROLE',
            'ROLE_VIEW', 'ROLE_CREATE', 'ROLE_UPDATE', 'ROLE_ASSIGN', 'ROLE_REVOKE',
            'PERMISSION_VIEW', 'PERMISSION_ASSIGN', 'PERMISSION_REVOKE',
            'ASSET_VIEW', 'ASSET_CREATE', 'ASSET_UPDATE', 'ASSETCHANGESTATUS',
            'ASSET_TRANSFER', 'ASSET_ARCHIVE', 'ASSET_RETIRE', 'ASSET_EXPORT',
            'CATEGORY_VIEW', 'CATEGORY_CREATE', 'CATEGORY_UPDATE', 'CATEGORY_DELETE',
            'LOCATION_VIEW', 'LOCATION_CREATE', 'LOCATION_UPDATE', 'LOCATION_DELETE',
            'QR_VIEW', 'QR_GENERATE', 'QR_PRINT', 'QR_SCAN', 'QR_REVOKE', 'QR_REGENERATE',
            'BORROWING_VIEW', 'BORROWING_CREATE', 'BORROWING_APPROVE', 'BORROWING_REJECT',
            'BORROWING_ISSUE', 'BORROWING_RETURN', 'BORROWING_EXTEND', 'BORROWING_CANCEL',
            'BORROWINGOVERDUEVIEW',
            'INSPECTION_VIEW', 'INSPECTION_CREATE', 'INSPECTION_UPDATE',
            'INSPECTION_SUBMIT', 'INSPECTION_REVIEW',
            'MAINTENANCE_VIEW', 'MAINTENANCE_CREATE', 'MAINTENANCE_ASSIGN',
            'MAINTENANCE_UPDATE', 'MAINTENANCE_START', 'MAINTENANCE_COMPLETE',
            'MAINTENANCE_REVIEW', 'MAINTENANCECOSTVIEW',
            'HISTORY_VIEW', 'HISTORY_EXPORT',
            'AUDITLOGVIEW', 'AUDITREPORTVIEW', 'AUDITREPORTEXPORT', 'AUDITNOTECREATE',
            'REPORTDASHBOARDVIEW', 'REPORTASSETVIEW', 'REPORTBORROWINGVIEW',
            'REPORTMAINTENANCEVIEW', 'REPORTFINANCIALVIEW', 'REPORT_EXPORT',
            'NOTIFICATION_VIEW', 'NOTIFICATIONMARKREAD', 'NOTIFICATION_MANAGE',
            'NOTIFICATIONSETTINGSUPDATE',
            'SYSTEMSETTINGSVIEW', 'SYSTEMSETTINGSUPDATE',
            'SYSTEMSECURITYVIEW', 'SYSTEMSECURITYUPDATE',
            'SYSTEMBACKUPMANAGE', 'SYSTEMLOGVIEW',
        ];

        DB::transaction(function () use ($roles, $permissions): void {
            foreach ($roles as $name) {
                Role::query()->firstOrCreate(['name' => $name]);
            }

            foreach ($permissions as $name) {
                Permission::query()->firstOrCreate(['name' => $name]);
            }

            $admin = Role::query()->where('name', 'مدير النظام')->firstOrFail();
            $permissionIds = Permission::query()
                ->whereIn('name', $permissions)
                ->pluck('id')
                ->all();

            $admin->permissions()->syncWithoutDetaching($permissionIds);

            // Approvers can review borrowing requests without receiving administrator access.
            $approver = Role::query()->where('name', 'مسؤول الاعتماد')->firstOrFail();
            $approverPermissionIds = Permission::query()
                ->whereIn('name', ['BORROWING_VIEW', 'BORROWING_APPROVE', 'BORROWING_REJECT'])
                ->pluck('id')
                ->all();

            $approver->permissions()->syncWithoutDetaching($approverPermissionIds);
        });
    }
}
