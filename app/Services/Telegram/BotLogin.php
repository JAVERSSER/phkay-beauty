<?php

namespace App\Services\Telegram;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as TelegramUser;

/**
 * Log in through our Telegram bot, for phones. Telegram's own login page opens the app with
 * a tg:// link, which some phones block. The t.me link to a bot does open it.
 *
 * The bot answers with a code to type in the shop. Pressing Start is not enough, because
 * somebody could send their own link to a customer and get into that customer's account.
 */
class BotLogin
{
    private const SESSION_KEY = 'telegram_bot_login';

    private const MINUTES = 10;

    private const TRIES = 5;

    public function __construct(private Session $session) {}

    public function isConfigured(): bool
    {
        return filled(config('services.telegram_bot.username'))
            && filled(config('services.telegram_bot.webhook_secret'));
    }

    public function suits(Request $request): bool
    {
        return $this->isConfigured()
            // The login page adds "phone", because some phone browsers say they are a computer.
            && ($request->boolean('phone')
                || preg_match('/iPhone|iPad|iPod|Android/i', (string) $request->userAgent()) === 1);
    }

    /** Begin a login that only this browser can finish. */
    public function start(): void
    {
        $this->forget();
        $token = Str::random(40);
        Cache::put($this->key($token), ['code' => null, 'person' => null], now()->addMinutes(self::MINUTES));
        $this->session->put(self::SESSION_KEY, $token);
    }

    /** The link that opens our bot in the Telegram app. Null when no login was started. */
    public function url(): ?string
    {
        $token = $this->session->get(self::SESSION_KEY);

        return is_string($token)
            ? 'https://t.me/'.ltrim(config()->string('services.telegram_bot.username'), '@').'?start='.$token
            : null;
    }

    /**
     * Somebody pressed Start. Returns the code to send them, or null when the link is too old
     * or another person used it first.
     *
     * @param  array{id: string, name: string, username: string|null}  $person
     */
    public function codeFor(string $token, array $person): ?string
    {
        $login = Cache::get($this->key($token));

        if (! is_array($login) || ($login['person'] !== null && $login['person']['id'] !== $person['id'])) {
            return null;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key($token), ['code' => Hash::make($code), 'person' => $person], now()->addMinutes(self::MINUTES));

        return $code;
    }

    /** The person who got this code, or null when it is wrong or too old. */
    public function verify(string $code): ?TelegramUser
    {
        $token = $this->session->get(self::SESSION_KEY);

        // Counted before the check, so many guesses at once do not help.
        if (! is_string($token)
            || RateLimiter::hit($this->key($token).':tries', self::MINUTES * 60) > self::TRIES) {
            return null;
        }

        $login = Cache::get($this->key($token));

        if (! is_array($login) || ! is_string($login['code']) || ! Hash::check($code, $login['code'])) {
            return null;
        }

        $this->forget();

        return (new TelegramUser)->map([
            'name' => $login['person']['name'],
            'nickname' => $login['person']['username'],
            'telegram_user_id' => $login['person']['id'],
        ]);
    }

    private function forget(): void
    {
        $token = $this->session->pull(self::SESSION_KEY);

        if (is_string($token)) {
            Cache::forget($this->key($token));
        }
    }

    private function key(string $token): string
    {
        return 'telegram-bot-login:'.hash('sha256', $token);
    }
}
