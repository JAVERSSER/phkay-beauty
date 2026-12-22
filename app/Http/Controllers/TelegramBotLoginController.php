<?php

namespace App\Http\Controllers;

use App\Actions\Auth\FindOrCreateCustomer;
use App\Actions\Auth\LogInCustomer;
use App\Enums\LoginProvider;
use App\Services\Telegram\BotLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Log in with the button from our Telegram bot. SocialLoginController sends phones here. */
class TelegramBotLoginController extends Controller
{
    public function __construct(private BotLogin $botLogin) {}

    public function code(): Response|RedirectResponse
    {
        $url = $this->botLogin->url();

        return $url === null ? to_route('login') : Inertia::render('auth/telegram-code', ['url' => $url]);
    }

    public function link(Request $request, string $token, FindOrCreateCustomer $findOrCreateCustomer, LogInCustomer $logInCustomer): RedirectResponse
    {
        $login = $this->botLogin->logIn($token);

        if ($login === null) {
            return to_route('login')->withErrors([
                'login' => __('This login button is too old or was used already. Please press Continue with Telegram again.'),
            ]);
        }

        return $logInCustomer->handle($request, $findOrCreateCustomer->handle(LoginProvider::Telegram, $login));
    }
}
