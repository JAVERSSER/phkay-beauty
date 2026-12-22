<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\UseAdminSession;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Email verification for both sides: the shop and the admin each have the
 * notice and the resend button, and one link in the email works for both.
 */
class EmailVerificationController extends Controller
{
    public function notice(Request $request): Response|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($this->home($request));
        }

        return Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($this->home($request));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * Needs no login: the link is signed and was sent to that email address. So it
     * also works when the person opens it in a browser where they are not logged in.
     */
    public function verify(string $id, string $hash): RedirectResponse
    {
        $user = User::query()->find($id);

        abort_unless($user !== null && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect(route($user->is_admin ? 'admin.profile.edit' : 'profile.edit').'?verified=1');
    }

    private function home(Request $request): string
    {
        return route(UseAdminSession::isAdminArea($request) ? 'admin.home' : 'dashboard');
    }
}
