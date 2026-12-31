<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Signs out anyone whose account has been switched off, on their next click. */
class ActiveStaff
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson() ? abort(401) : redirect('/useluminii/login');
        }

        return $next($request);
    }
}
