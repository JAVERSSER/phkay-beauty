<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checked on every request and not at login, so it covers every way to log in
 * and also people who were already logged in when an admin blocked them.
 */
class LogOutBlockedUsers
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->blocked_at === null) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = __('Your account is blocked. Please contact the shop.');

        return $request->expectsJson()
            ? response()->json(['message' => $message], 403)
            : to_route(UseAdminSession::isAdminArea($request) ? 'admin.login' : 'login')->withErrors(['login' => $message]);
    }
}
