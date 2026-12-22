<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The last step of every customer login, after they proved who they are. */
class LogInCustomer
{
    public function handle(Request $request, User $user): RedirectResponse
    {
        // Always the shop's login, also for an admin account: it gives no access to
        // the admin, which has its own login with the password and the authenticator
        // app (see UseAdminSession).
        Auth::guard('web')->login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('products.index'));
    }
}
