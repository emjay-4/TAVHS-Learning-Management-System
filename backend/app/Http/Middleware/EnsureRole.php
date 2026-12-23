<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        abort_unless($user && in_array($user->role, $roles, true), 403, 'You are not allowed to do this.');
        abort_unless($user->profile(), 403, 'Your account has no profile. Ask the school to fix it.');

        return $next($request);
    }
}
