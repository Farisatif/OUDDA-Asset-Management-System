<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'تم تجاوز عدد محاولات الدخول. حاول مجدداً بعد دقيقة.',
            ]);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            ActivityLog::create([
                'user_id' => User::query()->where('email', $credentials['email'])->value('id'),
                'action' => 'auth.login_failed',
                'description' => 'فشل محاولة تسجيل دخول',
                'new_values' => ['ip_address' => $request->ip()],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'بيانات الدخول غير صحيحة.',
            ]);
        }

        $user = Auth::user();

        if ($user->account_status !== 'active') {
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'auth.login_rejected_inactive',
                'description' => 'محاولة دخول بحساب غير نشط أو موقوف',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            Auth::logout();
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'هذا الحساب غير نشط أو موقوف. راجع مدير النظام.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'auth.login_succeeded',
            'description' => 'تسجيل دخول ناجح',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        // Never trust a previously intended URL here: it may point to a page
        // the authenticated user is not authorized to access (for example /dashboard).
        return redirect()->to($this->defaultDestinationFor($user));
    }

    /**
     * Choose a landing page the signed-in user is actually allowed to view.
     */
    private function defaultDestinationFor(User $user): string
    {
        $destinations = [
            'REPORTDASHBOARDVIEW' => 'dashboard',
            'BORROWING_VIEW' => 'borrowings.index',
            'ASSET_VIEW' => 'assets.index',
            'CATEGORY_VIEW' => 'categories.index',
            'LOCATION_VIEW' => 'locations.index',
            'QR_VIEW' => 'qr.index',
            'INSPECTION_VIEW' => 'inspections.index',
            'MAINTENANCE_VIEW' => 'maintenance.index',
            'ACCOUNT_VIEW' => 'users.index',
            'ROLE_VIEW' => 'roles.index',
            'NOTIFICATION_VIEW' => 'notifications.index',
            'HISTORY_VIEW' => 'history.index',
            'AUDITLOGVIEW' => 'audit.index',
            'REPORTASSETVIEW' => 'reports.index',
            'SYSTEMSETTINGSVIEW' => 'settings.index',
        ];

        foreach ($destinations as $permission => $routeName) {
            if ($user->hasPermission($permission)) {
                return route($routeName);
            }
        }

        // Every active authenticated user can access the password page.
        return route('password.edit');
    }

    public function destroy(Request $request)
    {
        $user = $request->user();

        if ($user) {
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'auth.logout',
                'description' => 'تسجيل خروج',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }
}
