<?php

namespace App\Http\Controllers;

use App\Services\Telegram\BotLogin;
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
    public function __invoke(Request $request, BotLogin $botLogin): JsonResponse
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

        // Never in a group, where others could press the button.
        if (! is_string($text) || ! is_int($id) || $request->input('message.chat.type') !== 'private'
            || preg_match('/^\/start(?:\s+([A-Za-z0-9]{1,64}))?$/', trim($text), $matches) !== 1) {
            return response()->json(['ok' => true]);
        }

        $link = isset($matches[1]) ? $botLogin->linkFor($matches[1], [
            'id' => (string) $id,
            'name' => trim($request->string('message.from.first_name').' '.$request->string('message.from.last_name')),
            'username' => $request->input('message.from.username'),
        ]) : null;

        $answer = ['method' => 'sendMessage', 'chat_id' => $id];

        if ($link === null) {
            return response()->json([...$answer, 'text' => __('To log in, open the shop and press Continue with Telegram.')]);
        }

        return response()->json([
            ...$answer,
            'text' => __("Tap Log in to log in to :shop.\n\nNever forward this message to anyone. If you did not try to log in, ignore it.", [
                'shop' => config()->string('app.name'),
            ]),
            'reply_markup' => ['inline_keyboard' => [[['text' => __('Log in'), 'url' => $link]]]],
        ]);
    }
}
