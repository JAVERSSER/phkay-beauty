<?php

namespace App\Http\Middleware;

use App\Services\Cart;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'official' => config()->boolean('shop.official'),
            'locale' => app()->getLocale(),
            // The admin and the shop each have their own login, see UseAdminSession.
            'adminArea' => UseAdminSession::isAdminArea($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'cartCount' => fn () => app(Cart::class)->count(),
            // An object, so an empty cart is {} and not [] in JavaScript.
            'cartQuantities' => fn () => (object) app(Cart::class)->quantities(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
