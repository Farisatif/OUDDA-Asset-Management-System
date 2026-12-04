<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class CreateInitialAdmin extends Command
{
    protected $signature = 'oudda:create-admin';
    protected $description = 'Create the first OUDDA system administrator interactively';

    public function handle(): int
    {
        $role = Role::query()->where('name', 'مدير النظام')->first();

        if (!$role || !$role->permissions()->exists()) {
            $this->error('صلاحيات النظام غير مهيأة. نفّذ php artisan db:seed أولاً.');
            return self::FAILURE;
        }

        $name = trim((string) $this->ask('اسم مدير النظام'));
        $email = mb_strtolower(trim((string) $this->ask('البريد الإلكتروني')));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('الاسم أو البريد الإلكتروني غير صالح.');
            return self::FAILURE;
        }

        if (User::withTrashed()->where('email', $email)->exists()) {
            $this->error('يوجد حساب بهذا البريد الإلكتروني بالفعل.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('كلمة المرور (10 أحرف على الأقل وتتضمن حروفاً وأرقاماً)');

        if (strlen($password) < 10
            || !preg_match('/[A-Za-z]/', $password)
            || !preg_match('/[0-9]/', $password)) {
            $this->error('كلمة المرور يجب أن تكون 10 أحرف على الأقل وتتضمن حرفاً ورقماً.');
            return self::FAILURE;
        }

        $confirmation = (string) $this->secret('أعد إدخال كلمة المرور');
        if (!hash_equals($password, $confirmation)) {
            $this->error('كلمتا المرور غير متطابقتين.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password, $role): void {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role_id' => $role->id,
                'account_status' => 'active',
            ]);

            $user->roles()->sync([$role->id]);
        });

        $this->info('تم إنشاء حساب مدير النظام. سجّل الدخول بالبريد وكلمة المرور اللذين أدخلتهما.');
        return self::SUCCESS;
    }
}
