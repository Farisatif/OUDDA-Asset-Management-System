<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        // Always keep the response generic so the page does not disclose whether an email exists.
        return back()->with('status', 'إذا كان البريد مسجلاً وقادراً على استقبال الرسائل، فسيتم إرسال تعليمات الاستعادة إليه.')
            ->withInput($request->only('email'));
    }
}
