<?php

namespace App\Http\Controllers;

use App\Actions\Auth\FindOrCreateCustomer;
use App\Actions\Auth\LogInCustomer;
use App\Enums\LoginProvider;
use App\Services\Telegram\BotLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Log in with a code from our Telegram bot. SocialLoginController sends phones here. */
class TelegramBotLoginController extends Controller
{
    public function __construct(private BotLogin $botLogin) {}

    public function code(): Response|RedirectResponse
    {
        $url = $this->botLogin->url();

        return $url === null ? to_route('login') : Inertia::render('auth/telegram-code', ['url' => $url]);
    }

    public function verify(Request $request, FindOrCreateCustomer $findOrCreateCustomer, LogInCustomer $logInCustomer): RedirectResponse
    {
        $input = $request->validate(['code' => ['required', 'string', 'digits:6']]);
        $login = $this->botLogin->verify($input['code']);

        if ($login === null) {
            throw ValidationException::withMessages([
                'code' => __('This code is wrong or too old. Check it, or ask for a new one.'),
            ]);
        }

        return $logInCustomer->handle($request, $findOrCreateCustomer->handle(LoginProvider::Telegram, $login));
    }
}
