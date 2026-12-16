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

        // Never in a group, where others could read the code.
        if (! is_string($text) || ! is_int($id) || $request->input('message.chat.type') !== 'private'
            || preg_match('/^\/start(?:\s+([A-Za-z0-9]{1,64}))?$/', trim($text), $matches) !== 1) {
            return response()->json(['ok' => true]);
        }

        $code = isset($matches[1]) ? $botLogin->codeFor($matches[1], [
            'id' => (string) $id,
            'name' => trim($request->string('message.from.first_name').' '.$request->string('message.from.last_name')),
            'username' => $request->input('message.from.username'),
        ]) : null;

        $answer = ['method' => 'sendMessage', 'chat_id' => $id];

        if ($code === null) {
            return response()->json([...$answer, 'text' => __('To log in, open the shop and press Continue with Telegram.')]);
        }

        return response()->json([
            ...$answer,
            'text' => __("Your login code for :shop is :code\n\nType it in the shop where you pressed Continue with Telegram. Never give it to anyone. If you did not try to log in, ignore this message.", [
                'shop' => config()->string('app.name'),
                'code' => $code,
            ]),
            'reply_markup' => ['inline_keyboard' => [[['text' => __('Copy code'), 'copy_text' => ['text' => $code]]]]],
        ]);
    }
}
