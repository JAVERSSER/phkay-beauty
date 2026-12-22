<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the admin and the shop apart. Pages under /admin get their own session
 * cookie, only sent to /admin, and their own guard. An admin who is logged in to
 * the admin is a guest in the shop, and a customer has to log in again with an
 * admin account to see the admin.
 *
 * Runs before the session starts, so it can choose the cookie: see bootstrap/app.php.
 */
class UseAdminSession
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (self::isAdminArea($request)) {
            config([
                'session.cookie' => config('session.cookie').'-admin',
                'session.path' => '/admin',
            ]);
        }

        Auth::shouldUse(self::isAdminArea($request) ? 'admin' : 'web');

        return $next($request);
    }

    public static function isAdminArea(Request $request): bool
    {
        return $request->is('admin', 'admin/*');
    }

    /**
     * Pages both sides have, like the profile, are named "admin.profile.edit" on
     * the admin side and "profile.edit" in the shop. This gives the one for the
     * side of this request.
     */
    public static function route(Request $request, string $name): string
    {
        return self::isAdminArea($request) ? "admin.{$name}" : $name;
    }
}
