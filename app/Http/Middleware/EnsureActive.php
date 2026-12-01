<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) abort(401, 'This account has been suspended.');
            return redirect('/login')->with('toast', ['type' => 'error', 'message' => 'This account has been suspended. Please contact the administrator.']);
        }
        if ($u && (!$u->last_active_at || $u->last_active_at->lt(now()->subMinutes(5)))) {
            $u->forceFill(['last_active_at' => now()])->saveQuietly();
        }
        return $next($request);
    }
}
