<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset(
            $data,
            function ($user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'auth.password_reset',
                    'entity_type' => get_class($user),
                    'entity_id' => $user->id,
                    'description' => 'إعادة تعيين كلمة مرور الحساب عبر رمز الاستعادة',
                    'created_at' => now(),
                ]);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'تم تحديث كلمة المرور. يمكنك تسجيل الدخول الآن.')
            : back()->withErrors(['email' => 'تعذر استخدام رابط الاستعادة. ربما انتهت صلاحيته أو استُخدم سابقاً.']);
    }
}
