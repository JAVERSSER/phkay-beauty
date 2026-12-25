<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Telegram calls this when somebody writes to our bot. The answer to the request is also the
 * message we send back, so the live site does not need the bot token.
 *
 * @see https://core.telegram.org/bots/api#making-requests-when-getting-updates
 */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.telegram_bot.webhook_secret');

        abort_unless($secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 404);

        $text = $request->input('message.text');
        $id = $request->input('message.from.id');
        $chat = $request->input('message.chat.id');

        // For TELEGRAM_ADMIN_CHAT_IDS. Also in a group, where the bot can send the new orders to everyone in it.
        // "/chatid@our_bot" is how Telegram writes it when a group has several bots.
        if (is_string($text) && is_int($chat) && preg_match('/^\/chatid(?:@\w+)?$/i', trim($text)) === 1) {
            return response()->json([
                'method' => 'sendMessage',
                'chat_id' => $chat,
                'text' => "This chat's number is {$chat}\n\nTo get the shop's new orders here, add it to TELEGRAM_ADMIN_CHAT_IDS on the live site.",
                'reply_markup' => ['inline_keyboard' => [[['text' => 'Copy number', 'copy_text' => ['text' => (string) $chat]]]]],
            ]);
        }

        // Only in private: Telegram does not allow buttons that open the shop in a group.
        if (! is_string($text) || ! is_int($id) || $request->input('message.chat.type') !== 'private') {
            return response()->json(['ok' => true]);
        }

        if (preg_match('/^\/myid(?:@\w+)?$/i', trim($text)) === 1) {
            return response()->json([
                'method' => 'sendMessage',
                'chat_id' => $id,
                'text' => "Telegram ID របស់អ្នក៖ {$id}",
                'reply_markup' => ['inline_keyboard' => [[['text' => 'ចម្លងលេខ', 'copy_text' => ['text' => (string) $id]]]]],
            ]);
        }

        if (preg_match('/^\/contact(?:@\w+)?$/i', trim($text)) === 1) {
            return response()->json([
                'method' => 'sendMessage',
                'chat_id' => $id,
                'text' => "ទំនាក់ទំនង Phkay Beauty 🌸\nទូរស័ព្ទ៖ 069 297 337",
                'reply_markup' => ['inline_keyboard' => [[['text' => 'ចម្លងលេខ', 'copy_text' => ['text' => '069297337']]]]],
            ]);
        }

        if (preg_match('/^\/delivery(?:@\w+)?$/i', trim($text)) === 1) {
            return response()->json([
                'method' => 'sendMessage',
                'chat_id' => $id,
                'text' => $this->deliveryText(),
                'reply_markup' => $this->shopButton(),
            ]);
        }

        if (preg_match('/^\/hours(?:@\w+)?$/i', trim($text)) === 1) {
            return response()->json([
                'method' => 'sendMessage',
                'chat_id' => $id,
                'text' => "🕗 ម៉ោងបើក\nច័ន្ទ – អាទិត្យ៖ 8:00 ព្រឹក – 8:00 យប់\n\n🛍️ អាចបញ្ជាទិញតាមអនឡាញបាន ២៤ ម៉ោង។",
                'reply_markup' => $this->shopButton(),
            ]);
        }

        return response()->json([
            'method' => 'sendMessage',
            'chat_id' => $id,
            'text' => "សូមស្វាគមន៍មកកាន់ Phkay Beauty! 🌸\nចុចប៊ូតុងខាងក្រោម ដើម្បីបើកហាង។\n\n/start — ចាប់ផ្តើម\n/myid — មើល Telegram ID\n/contact — ទំនាក់ទំនង\n/delivery — ថ្លៃដឹកជញ្ជូន\n/hours — ម៉ោងបើក",
            'reply_markup' => $this->shopButton(),
        ]);
    }

    /** The same fees as at the checkout. */
    private function deliveryText(): string
    {
        $price = fn (string $key): string => '$'.number_format(config()->integer("shop.delivery.{$key}") / 100, 2);

        return implode("\n", [
            '🚚 ថ្លៃដឹកជញ្ជូន',
            "ភ្នំពេញ៖ {$price('fee_phnom_penh')}",
            "តាមខេត្ត៖ {$price('fee_province')}",
            '',
            "🎁 ដឹកជញ្ជូនឥតគិតថ្លៃចាប់ពី {$price('free_from')} ឬទិញចាប់ពី ".config()->integer('shop.delivery.free_products').' មុខឡើងទៅ។',
            '',
            'ក្រុមហ៊ុនដឹកជញ្ជូន៖ '.implode(', ', array_column(DeliveryCompany::cases(), 'value')),
        ]);
    }

    /**
     * Opens the shop inside Telegram, which only takes https.
     *
     * @return array<string, mixed>
     */
    private function shopButton(): array
    {
        return ['inline_keyboard' => [[['text' => '🛍️ ទិញឥឡូវនេះ', 'web_app' => ['url' => secure_url('/')]]]]];
    }
}
