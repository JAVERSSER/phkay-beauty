<?php

namespace App\Services\Telegram;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

/**
 * Messages from our bot to a customer, in their language. Telegram lets a bot write only to
 * people who have pressed Start in it, as everyone who logged in through the bot has.
 * Sent after the page has been answered, and a message that cannot be sent is only logged.
 */
class CustomerMessages
{
    /** The customer has a Telegram account we can write to. */
    public function canReach(Order $order): bool
    {
        return filled(config('services.telegram_bot.token')) && filled($order->user?->telegram_user_id);
    }

    /** Where the parcel is now, such as "Arrived at the Siem Reap branch". */
    public function parcelUpdate(Order $order, string $location): void
    {
        $this->send($order, fn (string $locale): array => [
            __('News about your order #:id from :shop:', ['id' => $order->id, 'shop' => config()->string('app.name')], $locale),
            $location,
            __('See your order: :url', ['url' => route('orders.show', $order)], $locale),
        ]);
    }

    /** Tells the customer about the order's new status, when it is one they hear about. */
    public function statusChanged(Order $order, OrderStatus $status): void
    {
        match ($status) {
            OrderStatus::Confirmed => $this->confirmed($order),
            OrderStatus::Shipped => $this->shipped($order->refresh()),
            OrderStatus::Delivered => $this->delivered($order),
            OrderStatus::Cancelled => $this->cancelled($order->refresh()),
            default => null,
        };
    }

    /** The shop accepted the order and starts preparing it. */
    public function confirmed(Order $order): void
    {
        $this->send($order, fn (string $locale): array => [
            __('Your order #:id from :shop is confirmed. We are preparing it now.', ['id' => $order->id, 'shop' => config()->string('app.name')], $locale),
            $order->payment?->paid_at !== null
                ? __('You have paid :total with ABA.', ['total' => '$'.number_format($order->total / 100, 2)], $locale)
                : __('You pay :total in cash when it arrives.', ['total' => '$'.number_format($order->total / 100, 2)], $locale),
            __('See your order: :url', ['url' => route('orders.show', $order)], $locale),
        ]);
    }

    /** The parcel left the shop, with how to follow it when the admin has entered that. */
    public function shipped(Order $order): void
    {
        $this->send($order, fn (string $locale): array => array_values(array_filter([
            __('Your order #:id from :shop is on its way!', ['id' => $order->id, 'shop' => config()->string('app.name')], $locale),
            $order->delivery_company !== null ? __('Delivery company: :company', ['company' => $order->delivery_company->value], $locale) : null,
            filled($order->tracking_number) ? __('Tracking number: :number', ['number' => $order->tracking_number], $locale) : null,
            __('See your order: :url', ['url' => route('orders.show', $order)], $locale),
        ])));
    }

    /** The parcel reached the customer. Their order page asks them to review what they bought. */
    public function delivered(Order $order): void
    {
        $this->send($order, fn (string $locale): array => [
            __('Your order #:id from :shop was delivered. Thank you for shopping with us!', ['id' => $order->id, 'shop' => config()->string('app.name')], $locale),
            __('Tell us how you like your products: :url', ['url' => route('orders.show', $order)], $locale),
        ]);
    }

    /** The shop cancelled the order. Not sent when the customers cancel it themselves. */
    public function cancelled(Order $order): void
    {
        $this->send($order, fn (string $locale): array => array_values(array_filter([
            __('Sorry, your order #:id from :shop was cancelled.', ['id' => $order->id, 'shop' => config()->string('app.name')], $locale),
            // The admin is told to refund it in PayWay.
            $order->payment?->paid_at !== null
                ? __('You paid :total with ABA. We will give the money back to you.', ['total' => '$'.number_format($order->total / 100, 2)], $locale)
                : null,
            __('If you have questions, please contact the shop.', [], $locale),
            __('See your order: :url', ['url' => route('orders.show', $order)], $locale),
        ])));
    }

    /** @param  callable(string): list<string>  $paragraphs  Given the customer's language. */
    private function send(Order $order, callable $paragraphs): void
    {
        if (! $this->canReach($order)) {
            return;
        }

        $user = $order->user;
        $text = implode("\n\n", $paragraphs($user->locale->value));
        $chat = $user->telegram_user_id;

        defer(function () use ($chat, $text, $order): void {
            $token = config()->string('services.telegram_bot.token');

            try {
                $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chat,
                    'text' => $text,
                    'link_preview_options' => ['is_disabled' => true],
                ]);

                if ($response->json('ok') !== true) {
                    Log::warning("Telegram did not send the message about order #{$order->id}: ".$response->json('description', 'no reason given'));
                }
            } catch (ConnectionException) {
                // Not the exception's message, because the address in it has the token.
                Log::warning("Telegram could not be reached for the message about order #{$order->id}.");
            }
        });
    }
}
