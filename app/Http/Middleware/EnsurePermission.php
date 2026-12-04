<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        foreach (explode('&', $permissions) as $permission) {
            abort_unless($user->hasPermission(trim($permission)), 403, 'ليس لديك الإذن لتنفيذ هذه العملية.');
        }

        return $next($request);
    }
}
