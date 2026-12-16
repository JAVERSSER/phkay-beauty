<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[Signature('telegram:connect {site : The live shop, like https://example.com} {--force : Also when the bot is connected to another address}')]
#[Description('Let the Telegram bot send its messages to the live shop, for the login on phones')]
class ConnectTelegramBot extends Command
{
    public function handle(): int
    {
        $token = (string) config('services.telegram_bot.token');
        $secret = (string) config('services.telegram_bot.webhook_secret');
        $username = ltrim((string) config('services.telegram_bot.username'), '@');
        $site = rtrim((string) $this->argument('site'), '/');

        if ($token === '' || $secret === '' || $username === '') {
            return $this->stop('Fill in TELEGRAM_BOT_TOKEN, TELEGRAM_BOT_USERNAME and TELEGRAM_WEBHOOK_SECRET in .env first.');
        }

        if (! Str::isUrl($site, ['https'])) {
            return $this->stop('The address must start with https://');
        }

        $url = $site.route('telegram.webhook', absolute: false);

        try {
            $bot = $this->callTelegram($token, 'getMe');

            if (strcasecmp((string) ($bot['username'] ?? ''), $username) !== 0) {
                return $this->stop('The token is wrong, or it belongs to another bot than TELEGRAM_BOT_USERNAME.');
            }

            $old = (string) ($this->callTelegram($token, 'getWebhookInfo')['url'] ?? '');

            if ($old !== '' && $old !== $url && ! $this->option('force')) {
                return $this->stop("This bot already sends its messages to {$old}. Add --force to replace that.");
            }

            if ($this->callTelegram($token, 'setWebhook', ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => ['message']]) === null) {
                return $this->stop('Telegram refused the address or the secret. The secret can only have letters, numbers, _ and -.');
            }
        } catch (ConnectionException) {
            // Not its message, because that has the token in it.
            return $this->stop('Telegram could not be reached.');
        }

        $this->components->info("@{$username} now sends its messages to {$url}");

        return self::SUCCESS;
    }

    /** @param  array<string, mixed>  $data */
    private function callTelegram(string $token, string $method, array $data = []): mixed
    {
        return Http::timeout(10)->post("https://api.telegram.org/bot{$token}/{$method}", $data)->json('result');
    }

    private function stop(string $message): int
    {
        $this->components->error($message);

        return self::FAILURE;
    }
}
