<?php

namespace App\Http\Controllers;

use App\Actions\Auth\FindOrCreateCustomer;
use App\Enums\LoginProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as ProviderRedirect;
use Throwable;

class SocialLoginController extends Controller
{
    public function redirect(LoginProvider $provider): ProviderRedirect
    {
        return $provider->isConfigured()
            ? Socialite::driver($provider->value)->redirect()
            : $this->failed(__('This login is not available yet. Please try the other one.'));
    }

    public function callback(Request $request, LoginProvider $provider, FindOrCreateCustomer $findOrCreateCustomer): RedirectResponse
    {
        // Without a code they pressed cancel, or opened this address by hand.
        if (! $provider->isConfigured() || ! is_string($request->query('code'))) {
            return $this->failed(__('You were not logged in. Please try again.'));
        }

        try {
            $login = Socialite::driver($provider->value)->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('You were not logged in. Please try again.'));
        }

        $user = $findOrCreateCustomer->handle($provider, $login);

        // Accounts with an authenticator app still need that second step.
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->id, 'login.remember' => true]);

            return to_route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function failed(string $message): RedirectResponse
    {
        return to_route('login')->withErrors(['login' => $message]);
    }
}
