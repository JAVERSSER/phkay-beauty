Here's how both parts work, using your own bot as the example.

## Part 1: Make commands like `/start`

When someone writes to your bot, Telegram sends the message to your store at `/telegram/webhook` (this is called a **webhook**). Your store's reply to that request becomes the bot's message.

**Step 1. Create the bot (already done).** In @BotFather, send `/newbot`, then choose a name and username. You get an **API token**, which you must keep secret.

**Step 2. Put the bot's details in `.env`.** The live site needs the same webhook secret in its own settings.
```
TELEGRAM_BOT_USERNAME=phkay_beauty_bot
TELEGRAM_BOT_TOKEN=your-token
TELEGRAM_WEBHOOK_SECRET=a-long-random-text
```

**Step 3. Connect the bot to your site (already done).**
```
php artisan telegram:connect https://phkay-beauty.vercel.app
```

**Step 4. Write the reply.** In [app/Http/Controllers/TelegramWebhookController.php](../app/Http/Controllers/TelegramWebhookController.php), add new commands above the last `return`, because that one answers everything else. For example, `/contact`:
```php
if (trim($text) === '/contact') {
    return response()->json([
        'method' => 'sendMessage',
        'chat_id' => $id,
        'text' => 'ទូរស័ព្ទ៖ 012 345 678',
    ]);
}
```

**Step 5. Show the commands in Telegram's menu.** In @BotFather, send `/setcommands`, pick your bot, then send:
```
start - ចាប់ផ្តើម
myid - មើល Telegram ID
```
This only creates the list. The replies come from step 4.

**Step 6. Commit and push to `main`.** Vercel redeploys, and then you can test it in Telegram.

## Part 2: Open your website as a Mini App

**Step 1. Put the website online with `https://`.** Yours is `https://phkay-beauty.vercel.app`. `localhost` won't work for customers.

**Step 2. Load Telegram's script and expand the page.** This is the basic version:
```html
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<script>
  Telegram.WebApp.ready();
  Telegram.WebApp.expand();
</script>
```
Your store does this in [resources/js/lib/telegram.ts](../resources/js/lib/telegram.ts), only when it's opened from Telegram.

**Step 3. Add the website to the bot.** In @BotFather, go to `/mybots` → your bot → **Bot Settings**:
- **Configure Mini App:** your website URL. This adds **Open App** to the bot's profile.
- **Menu Button:** the URL and a title, such as `Shop Now`. This is the button next to the message box.

**Step 4. Add a button under a bot message.** Put this in the reply from Part 1:
```php
'reply_markup' => ['inline_keyboard' => [[
    ['text' => '🛍️ ទិញឥឡូវនេះ', 'web_app' => ['url' => 'https://phkay-beauty.vercel.app']],
]]],
```
`web_app` opens the site inside Telegram, and only works in private chats. Using `'url' => 'https://...'` instead makes a normal link.

**Step 5. Test it.** Quit Telegram fully, reopen it, send `/start`, and tap the button.

A good first exercise is adding `/contact` yourself with your real phone number. If you'd rather I add it, send me the number and the text you want.