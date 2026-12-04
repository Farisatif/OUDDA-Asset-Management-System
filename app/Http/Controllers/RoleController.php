<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->with('permissions')
            ->orderBy('name')
            ->paginate(15);

        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        $permissionGroups = $this->permissionGroups();

        return view('roles.create', compact('permissionGroups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')],
            'description' => ['nullable', 'string'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['integer', 'distinct', Rule::exists('permissions', 'id')->whereNull('deleted_at')],
        ]);

        $role = DB::transaction(function () use ($data, $request): Role {
            $role = Role::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            $permissionIds = $oldValues['permission_ids'];
            if ($canAssignPermissions) {
                $permissionIds = $data['permissions'] ?? [];
                $role->permissions()->sync($permissionIds);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'role.created',
                'entity_type' => Role::class,
                'entity_id' => $role->id,
                'description' => 'إنشاء دور وظيفي جديد',
                'new_values' => [
                    'name' => $role->name,
                    'permission_ids' => $permissionIds,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $role;
        });

        return redirect()->route('roles.index')->with('success', 'تم إنشاء الدور بنجاح.');
    }

    public function edit(Role $role)
    {
        $role->load('permissions');
        $permissionGroups = $this->permissionGroups();

        return view('roles.edit', compact('role', 'permissionGroups'));
    }

    public function update(Request $request, Role $role)
    {
        $canAssignPermissions = $request->user()->hasPermission('PERMISSION_ASSIGN');
        $rules = [
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string'],
        ];

        if ($canAssignPermissions) {
            $rules['permissions'] = ['sometimes', 'array'];
            $rules['permissions.*'] = ['integer', 'distinct', Rule::exists('permissions', 'id')->whereNull('deleted_at')];
        }

        $data = $request->validate($rules);

        $oldValues = [
            'name' => $role->name,
            'description' => $role->description,
            'permission_ids' => $role->permissions()->pluck('permissions.id')->all(),
        ];

        DB::transaction(function () use ($data, $role, $request, $oldValues, $canAssignPermissions): void {
            $role->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            $permissionIds = $data['permissions'] ?? [];
            $role->permissions()->sync($permissionIds);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'role.updated',
                'entity_type' => Role::class,
                'entity_id' => $role->id,
                'description' => 'تعديل دور وظيفي أو صلاحياته',
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $role->name,
                    'description' => $role->description,
                    'permission_ids' => $permissionIds,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('roles.index')->with('success', 'تم تحديث بيانات الدور وصلاحياته.');
    }

    private function permissionGroups(): array
    {
        $labels = [
            'ACCOUNT' => 'الحسابات',
            'ROLE' => 'الأدوار',
            'PERMISSION' => 'الصلاحيات',
            'ASSET' => 'الأصول',
            'CATEGORY' => 'التصنيفات',
            'LOCATION' => 'المواقع',
            'QR' => 'رموز QR',
            'BORROWING' => 'الاستعارة والإرجاع',
            'INSPECTION' => 'الفحص',
            'MAINTENANCE' => 'الصيانة',
            'HISTORY' => 'السجل التاريخي',
            'AUDIT' => 'التدقيق',
            'REPORT' => 'التقارير',
            'NOTIFICATION' => 'الإشعارات',
            'SYSTEM' => 'إعدادات النظام',
        ];

        $permissions = Permission::query()->orderBy('name')->get();

        return $permissions->groupBy(function (Permission $permission) use ($labels): string {
            foreach ($labels as $prefix => $label) {
                if (str_starts_with($permission->name, $prefix)) {
                    return $label;
                }
            }

            return 'صلاحيات أخرى';
        })->all();
    }
}
