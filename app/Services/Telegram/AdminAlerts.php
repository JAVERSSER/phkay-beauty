<?php

namespace App\Services\Telegram;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

/**
 * Messages from our bot to the shop's own Telegram, so nobody has to watch the admin for new orders.
 * Sent after the page has been answered, so a slow Telegram never makes a customer wait,
 * and a message that cannot be sent never stops an order.
 */
class AdminAlerts
{
    public function isConfigured(): bool
    {
        return filled(config('services.telegram_bot.token')) && $this->chats() !== [];
    }

    /** An order the shop can start on: paid online, or to be paid in cash on delivery. */
    public function newOrder(Order $order): void
    {
        $this->send(fn (): string => $this->describe($order, "New order #{$order->id}"));
    }

    /** The money came in after the order was cancelled, so somebody must give it back. */
    public function paidAfterCancel(Order $order, string $tranId): void
    {
        $this->send(fn (): string => $this->describe($order, "Order #{$order->id} was paid after it was cancelled. Refund ABA payment {$tranId}."));
    }

    /** @param  callable(): string  $text */
    private function send(callable $text): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        defer(function () use ($text): void {
            $message = $text();
            $token = config()->string('services.telegram_bot.token');

            foreach ($this->chats() as $chat) {
                try {
                    $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                        'chat_id' => $chat,
                        'text' => $message,
                        'link_preview_options' => ['is_disabled' => true],
                    ]);

                    if ($response->json('ok') !== true) {
                        Log::warning("Telegram did not send the alert to chat {$chat}: ".$response->json('description', 'no reason given'));
                    }
                } catch (ConnectionException) {
                    // Not the exception's message, because the address in it has the token.
                    Log::warning("Telegram could not be reached for the alert to chat {$chat}.");
                }
            }
        });
    }

    private function describe(Order $order, string $title): string
    {
        // English like the rest of the admin, whatever language the customer chose.
        $order->loadMissing('items:id,order_id,product_name,variant_name,quantity', 'payment');

        $items = $order->items->map(fn (OrderItem $item): string => "• {$item->quantity} × {$item->product_name} ({$item->variant_name})");

        return implode("\n", [
            $title,
            '',
            $order->name.' · '.$order->phone,
            $order->address.', '.$order->city,
            ...($order->note ? ["Note: {$order->note}"] : []),
            '',
            ...$items,
            '',
            'Total: $'.number_format($order->total / 100, 2).' · '
                .($order->payment?->paid_at !== null ? 'Paid with ABA' : 'Cash on delivery'),
            route('admin.orders.show', $order),
        ]);
    }

    /** @return list<string> */
    private function chats(): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', (string) config('services.telegram_bot.admin_chats')))));
    }
}
