<?php

namespace App\Services\Telegram;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as TelegramUser;

/**
 * Log in through our Telegram bot, for phones. Telegram's own login page opens the app with
 * a tg:// link, which some phones block. The t.me link to a bot does open it.
 *
 * The bot answers with a Log in button, and the browser that opens it is logged in. Pressing
 * Start does not log in the browser that started, because somebody could send their own link
 * to a customer and get into that customer's account.
 */
class BotLogin
{
    private const SESSION_KEY = 'telegram_bot_login';

    private const MINUTES = 10;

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

    /** Begin a login, for the link to our bot. */
    public function start(): void
    {
        $token = $this->session->pull(self::SESSION_KEY);

        if (is_string($token)) {
            Cache::forget($this->key($token));
        }

        $token = Str::random(40);
        Cache::put($this->key($token), ['person' => null, 'link' => null], now()->addMinutes(self::MINUTES));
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
     * Somebody pressed Start. Returns the login link to send them, or null when the bot link
     * is too old or another person used it first. Only the newest login link works.
     *
     * @param  array{id: string, name: string, username: string|null}  $person
     */
    public function linkFor(string $token, array $person): ?string
    {
        $login = Cache::get($this->key($token));

        if (! is_array($login) || ($login['person'] !== null && $login['person']['id'] !== $person['id'])) {
            return null;
        }

        $link = Str::random(40);
        Cache::put($this->key($token), ['person' => $person, 'link' => hash('sha256', $link)], now()->addMinutes(self::MINUTES));
        Cache::put($this->linkKey($link), $token, now()->addMinutes(self::MINUTES));

        return route('telegram-login.link', $link);
    }

    /** The person this login link was sent to, or null when it is wrong, old or used. */
    public function logIn(string $link): ?TelegramUser
    {
        $token = Cache::pull($this->linkKey($link));
        $login = is_string($token) ? Cache::get($this->key($token)) : null;

        if (! is_array($login) || ! is_string($login['link']) || ! hash_equals($login['link'], hash('sha256', $link))) {
            return null;
        }

        Cache::forget($this->key($token));

        if ($this->session->get(self::SESSION_KEY) === $token) {
            $this->session->forget(self::SESSION_KEY);
        }

        return (new TelegramUser)->map([
            'name' => $login['person']['name'],
            'nickname' => $login['person']['username'],
            'telegram_user_id' => $login['person']['id'],
        ]);
    }

    private function key(string $token): string
    {
        return 'telegram-bot-login:'.hash('sha256', $token);
    }

    private function linkKey(string $link): string
    {
        return 'telegram-bot-login-link:'.hash('sha256', $link);
    }
}
