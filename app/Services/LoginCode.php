<?php

namespace App\Services;

use App\Services\Sms\PlasGate;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * The six digits we text to a phone. A code only works in the browser that
 * asked for it, for five minutes, once, and with five tries.
 */
class LoginCode
{
    private const SESSION_KEY = 'phone_login';

    private const MINUTES = 5;

    private const TRIES = 5;

    public function __construct(private Session $session, private PlasGate $sms) {}

    /** The phone that was sent a code from this browser. */
    public function phone(): ?string
    {
        return $this->session->get(self::SESSION_KEY.'.phone');
    }

    /** The made-up phone for trying the login. Never works on the real site. */
    public function isFake(string $phone): bool
    {
        return app()->environment('local', 'testing')
            && filled(config('services.fake_phone.code'))
            && $phone === config('services.fake_phone.number');
    }

    public function send(string $phone): void
    {
        if ($this->isFake($phone)) {
            $code = (string) config('services.fake_phone.code');
        } else {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $this->sms->send($phone, sprintf(
                '%s is your %s login code. It works for %d minutes. Do not share it.',
                $code, config('app.name'), self::MINUTES,
            ));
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
