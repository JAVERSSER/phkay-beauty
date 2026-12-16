<?php

namespace App\Services\Sms;

use App\Exceptions\SmsException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Sends text messages to Cambodian phones with PlasGate. */
class PlasGate
{
    public function isConfigured(): bool
    {
        return filled(config('services.plasgate.private_key'))
            && filled(config('services.plasgate.secret'))
            && filled(config('services.plasgate.sender'));
    }

    /** Without keys, only a developer's own computer can pretend to send. */
    public function isAvailable(): bool
    {
        return $this->isConfigured() || app()->isLocal();
    }

    /**
     * @param  string  $phone  Like +85512345678
     *
     * @throws SmsException
     */
    public function send(string $phone, string $text): void
    {
        if (! $this->isConfigured()) {
            if (! app()->isLocal()) {
                throw new SmsException('PlasGate has no keys.');
            }

            Log::info("SMS to {$phone}: {$text}");

            return;
        }

        try {
            $response = Http::withHeader('X-Secret', config()->string('services.plasgate.secret'))
                ->withQueryParameters(['private_key' => config()->string('services.plasgate.private_key')])
                ->timeout(10)
                ->post(config()->string('services.plasgate.url').'/rest/send', [
                    'to' => ltrim($phone, '+'),
                    'sender' => config()->string('services.plasgate.sender'),
                    'content' => $text,
                ]);
        } catch (ConnectionException) {
            // Its message holds the address with our private key, so it is not passed on.
            throw new SmsException('PlasGate could not be reached.');
        }

        if (! $response->successful()) {
            // The reason is for the log. It must not hold our keys or the login code.
            $reason = Str::limit(str_replace([
                config()->string('services.plasgate.private_key'),
                config()->string('services.plasgate.secret'),
                $text,
            ], '[hidden]', $response->body()), 300);

            throw new SmsException("PlasGate answered {$response->status()}: {$reason}");
        }
    }
}
