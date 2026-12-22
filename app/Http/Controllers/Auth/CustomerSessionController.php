<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The shop's login page and logout. Admins log in and out under /admin, with
 * Fortify, and that does not touch this login.
 */
class CustomerSessionController extends Controller
{
    /**
     * Customers log in with Telegram, Google or their phone.
     */
    public function create(): Response
    {
        return Inertia::render('auth/social-login');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
