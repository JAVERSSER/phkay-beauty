<?php

namespace App\Services;

use App\Services\Telegram\TelegramGateway;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * The six digits we send to the Telegram of a phone. A code only works in the browser that
 * asked for it, for five minutes, once, and with five tries.
 */
class LoginCode
{
    private const SESSION_KEY = 'phone_login';

    private const MINUTES = 5;

    private const TRIES = 5;

    public function __construct(private Session $session, private TelegramGateway $telegram) {}

    /** The phone that was sent a code from this browser. */
    public function phone(): ?string
    {
        return $this->session->get(self::SESSION_KEY.'.phone');
    }

    /** The made-up phone for trying the login, or every phone when it is "any". Never works on the real site. */
    public function isFake(string $phone): bool
    {
        $number = config('services.fake_phone.number');

        return app()->environment('local', 'testing')
            && filled(config('services.fake_phone.code'))
            && ($number === 'any' || $phone === $number);
    }

    public function send(string $phone): void
    {
        if ($this->isFake($phone)) {
            $code = (string) config('services.fake_phone.code');
        } else {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $this->telegram->send($phone, $code, self::MINUTES * 60);
        }

        // Only now, so the code before this one keeps working if sending failed.
        $this->forget();
        $id = Str::random(40);
        Cache::put($this->key($id), Hash::make($code), now()->addMinutes(self::MINUTES));
        $this->session->put(self::SESSION_KEY, ['phone' => $phone, 'id' => $id]);
    }

    /** The phone that is now proven, or null when the code is wrong or too old. */
    public function verify(string $code): ?string
    {
        $phone = $this->phone();
        $id = $this->session->get(self::SESSION_KEY.'.id');

        // Counted before the check, so many guesses at once do not help.
        if ($phone === null || $id === null
            || RateLimiter::hit($this->key($id).':tries', self::MINUTES * 60) > self::TRIES) {
            return null;
        }

        $hash = Cache::get($this->key($id));

        if (! is_string($hash) || ! Hash::check($code, $hash)) {
            return null;
        }

        $this->forget();

        return $phone;
    }

    private function forget(): void
    {
        $old = $this->session->pull(self::SESSION_KEY);

        if (isset($old['id'])) {
            Cache::forget($this->key($old['id']));
        }
    }

    private function key(string $id): string
    {
        return "login-code:{$id}";
    }
}
