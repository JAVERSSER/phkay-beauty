<?php

namespace App\Services\Telegram;

use App\Exceptions\LoginCodeException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends login codes to the Telegram account of a phone number. Telegram writes
 * the message itself, we only choose the code.
 *
 * @see https://core.telegram.org/gateway/api
 */
class TelegramGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.telegram_gateway.token'));
    }

    /** Without a token, only a developer's own computer can pretend to send. */
    public function isAvailable(): bool
    {
        return $this->isConfigured() || app()->isLocal();
    }

    /**
     * @param  string  $phone  Like +85512345678
     * @param  int  $seconds  A code not delivered by then is refunded.
     *
     * @throws LoginCodeException
     */
    public function send(string $phone, string $code, int $seconds): void
    {
        if (! $this->isConfigured()) {
            if (! app()->isLocal()) {
                throw new LoginCodeException('Telegram Gateway has no token.');
            }

            Log::info("Telegram message to {$phone}: {$code} is your login code.");

            return;
        }

        try {
            $response = Http::withToken(config()->string('services.telegram_gateway.token'))
                ->timeout(10)
                ->post(config()->string('services.telegram_gateway.url').'/sendVerificationMessage', [
                    'phone_number' => $phone,
                    'code' => $code,
                    'ttl' => $seconds,
                ]);
        } catch (ConnectionException) {
            throw new LoginCodeException('Telegram Gateway could not be reached.');
        }

        // Telegram can also refuse with a normal 200 answer, for example when the phone has no Telegram.
        if (! $response->successful() || $response->json('ok') !== true) {
            $error = $response->json('error');

            throw new LoginCodeException("Telegram Gateway answered {$response->status()}: ".(is_string($error) ? $error : 'no reason given'));
        }
    }
}
