<?php

namespace App\Http\Controllers;

use App\Actions\Auth\FindOrCreateCustomer;
use App\Actions\Auth\LogInCustomer;
use App\Enums\LoginProvider;
use App\Services\Telegram\BotLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as ProviderRedirect;
use Throwable;

class SocialLoginController extends Controller
{
    public function redirect(Request $request, LoginProvider $provider, BotLogin $botLogin): ProviderRedirect
    {
        if (! $provider->isConfigured()) {
            return $this->failed(__('This login is not available yet. Please try the other one.'));
        }

        // The provider sends people back to APP_URL. If they start at another address of
        // the shop, like without www, their session is not there. So move them first, but
        // only once, in case a proxy hides the address they really use.
        $shop = config()->string('app.url');

        if ($request->getHttpHost() !== Request::create($shop)->getHttpHost() && ! $request->has('moved')) {
            return redirect()->away(rtrim($shop, '/').route('social-login.redirect', [
                $provider, 'moved' => 1, ...($request->boolean('phone') ? ['phone' => 1] : []),
            ], absolute: false));
        }

        // Telegram's own page cannot always open the app on a phone.
        if ($provider === LoginProvider::Telegram && $botLogin->suits($request)) {
            $botLogin->start();

            return to_route('telegram-login.code');
        }

        return Socialite::driver($provider->value)->redirect();
    }

    public function callback(Request $request, LoginProvider $provider, FindOrCreateCustomer $findOrCreateCustomer, LogInCustomer $logInCustomer): RedirectResponse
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

        return $logInCustomer->handle($request, $findOrCreateCustomer->handle($provider, $login));
    }

    private function failed(string $message): RedirectResponse
    {
        return to_route('login')->withErrors(['login' => $message]);
    }
}
