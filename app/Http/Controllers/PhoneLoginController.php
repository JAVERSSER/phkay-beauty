<?php

namespace App\Http\Controllers;

use App\Actions\Auth\LogInCustomer;
use App\Exceptions\LoginCodeException;
use App\Models\User;
use App\Services\LoginCode;
use App\Services\PhoneNumber;
use App\Services\Telegram\TelegramGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Log in with a code sent to the Telegram of a phone. New phones get an account. */
class PhoneLoginController extends Controller
{
    public function __construct(private LoginCode $loginCode) {}

    /** Send a code, or a new one. */
    public function store(Request $request, TelegramGateway $telegram): RedirectResponse
    {
        $input = $request->validate(['phone' => ['required', 'string', 'max:30']]);
        $phone = PhoneNumber::normalize($input['phone']);

        if ($phone === null) {
            $this->fail('phone', __('Enter a Cambodian mobile number, like 012 345 678.'));
        }

        // The made-up phone gets no message, so there is nothing to check or limit.
        if (! $this->loginCode->isFake($phone)) {
            if (! $telegram->isAvailable()) {
                $this->fail('phone', __('This login is not available yet. Please try the other one.'));
            }

            $this->limitMessages($phone, (string) $request->ip());
        }

        try {
            $this->loginCode->send($phone);
        } catch (LoginCodeException $exception) {
            report($exception);
            $this->fail('phone', __('We could not send the code. Check that this number uses Telegram, then try again in a minute.'));
        }

        return to_route('phone-login.code');
    }

    public function code(): Response|RedirectResponse
    {
        $phone = $this->loginCode->phone();

        return $phone === null ? to_route('login') : Inertia::render('auth/phone-code', ['phone' => $phone]);
    }

    public function verify(Request $request, LogInCustomer $logInCustomer): RedirectResponse
    {
        $input = $request->validate(['code' => ['required', 'string', 'digits:6']]);
        $phone = $this->loginCode->verify($input['code']);

        if ($phone === null) {
            $this->fail('code', __('This code is wrong or too old. Check it, or ask for a new one.'));
        }

        // The number stands in for the name until their first order.
        $user = User::query()->createOrFirst(['phone' => $phone], ['name' => $phone]);

        return $logInCustomer->handle($request, $user);
    }

    /** Every message costs money, and nobody should be flooded with them. */
    private function limitMessages(string $phone, string $ip): void
    {
        $limits = [
            ["login-code-sent:minute:{$phone}", 1, 60],
            ["login-code-sent:hour:{$phone}", 5, 3600],
            // Higher, because many customers can share one mobile network address.
            ["login-code-sent:ip:{$ip}", 20, 3600],
        ];

        foreach ($limits as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $this->fail('phone', __('Please wait :seconds seconds before you ask for another code.', [
                    'seconds' => RateLimiter::availableIn($key),
                ]));
            }
        }

        foreach ($limits as [$key, , $seconds]) {
            RateLimiter::hit($key, $seconds);
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
