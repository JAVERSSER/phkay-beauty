<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogOutBlockedUsers;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseAdminSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['sidebar_state']);

        $middleware->redirectGuestsTo(fn (Request $request) => route(
            UseAdminSession::isAdminArea($request) ? 'admin.login' : 'login',
        ));

        $middleware->redirectUsersTo(fn (Request $request) => route(
            UseAdminSession::isAdminArea($request) ? 'admin.home' : 'orders.index',
        ));

        // It chooses the session cookie, so it runs before everything else, even
        // before routing: building a controller like Fortify's login already opens
        // the session.
        $middleware->prepend(UseAdminSession::class);

        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            LogOutBlockedUsers::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
