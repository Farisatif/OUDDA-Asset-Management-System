<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->with('roles');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('account_status', $request->string('status')->toString());
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::query()->orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $canAssignRoles = $request->user()->hasPermission('ACCOUNTASSIGNROLE');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'account_status' => ['required', Rule::in(['active', 'inactive', 'suspended', 'locked', 'pending'])],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ];

        if ($canAssignRoles) {
            $rules['roles'] = ['required', 'array', 'min:1'];
            $rules['roles.*'] = ['integer', 'distinct', Rule::exists('roles', 'id')->whereNull('deleted_at')];
        }

        $data = $request->validate($rules);

        abort_unless($canAssignRoles, 403, 'لا تملك صلاحية إسناد الأدوار.');

        if ($data['account_status'] === 'active') {
            abort_unless($request->user()->hasPermission('ACCOUNT_ACTIVATE'), 403, 'لا تملك صلاحية تفعيل الحسابات.');
        } else {
            abort_unless($request->user()->hasPermission('ACCOUNT_DEACTIVATE'), 403, 'لا تملك صلاحية إنشاء حساب بهذه الحالة.');
        }

        DB::transaction(function () use ($data, $request): void {
            $roleIds = $data['roles'];

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'account_status' => $data['account_status'],
                'password' => $data['password'],
                'role_id' => $roleIds[0],
            ]);

            $user->roles()->sync($roleIds);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'user.created',
                'entity_type' => User::class,
                'entity_id' => $user->id,
                'description' => 'إنشاء حساب مستخدم جديد',
                'new_values' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'account_status' => $user->account_status,
                    'role_ids' => $roleIds,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('users.index')->with('success', 'تم إنشاء حساب المستخدم وإسناد الأدوار.');
    }

    public function edit(User $user)
    {
        $user->load('roles');
        $roles = Role::query()->orderBy('name')->get();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $canAssignRoles = $request->user()->hasPermission('ACCOUNTASSIGNROLE');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'account_status' => ['required', Rule::in(['active', 'inactive', 'suspended', 'locked', 'pending'])],
        ];

        if ($canAssignRoles && $request->has('roles')) {
            $rules['roles'] = ['required', 'array', 'min:1'];
            $rules['roles.*'] = ['integer', 'distinct', Rule::exists('roles', 'id')->whereNull('deleted_at')];
        }

        $data = $request->validate($rules);

        if ($user->id === $request->user()->id && $data['account_status'] !== 'active') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'account_status' => 'لا يمكنك تعطيل حسابك الحالي أو إيقافه من الجلسة نفسها.',
            ]);
        }

        if ($data['account_status'] !== $user->account_status) {
            $statusPermission = $data['account_status'] === 'active'
                ? 'ACCOUNT_ACTIVATE'
                : 'ACCOUNT_DEACTIVATE';
            abort_unless($request->user()->hasPermission($statusPermission), 403, 'لا تملك صلاحية تغيير حالة الحساب إلى الحالة المطلوبة.');
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'account_status' => $user->account_status,
            'role_ids' => $user->roles()->pluck('roles.id')->all(),
        ];

        DB::transaction(function () use ($data, $user, $canAssignRoles, $request, $oldValues): void {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'account_status' => $data['account_status'],
            ]);

            $newRoleIds = $oldValues['role_ids'];

            if ($canAssignRoles && isset($data['roles'])) {
                $newRoleIds = $data['roles'];
                $user->roles()->sync($newRoleIds);
                $user->update(['role_id' => $newRoleIds[0] ?? null]);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'user.updated',
                'entity_type' => User::class,
                'entity_id' => $user->id,
                'description' => 'تعديل بيانات حساب مستخدم أو حالته',
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'account_status' => $user->account_status,
                    'role_ids' => $newRoleIds,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('users.index')->with('success', 'تم تحديث بيانات الحساب.');
    }
}
