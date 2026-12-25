<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;

const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1';

beforeEach(function () {
    config([
        'services.telegram.client_id' => '12345', 'services.telegram.client_secret' => 'secret',
        'services.telegram_bot' => ['username' => 'shop_bot', 'webhook_secret' => 'hook-secret', 'token' => 'bot-token'],
    ]);
});

function writeToBot(string $text, array $from = [], string $chat = 'private', string $secret = 'hook-secret'): TestResponse
{
    return test()->postJson(route('telegram.webhook'), ['update_id' => 1, 'message' => [
        'text' => $text, 'chat' => ['id' => 1, 'type' => $chat],
        'from' => ['id' => 555, 'first_name' => 'Sokha', 'last_name' => 'Chan', 'username' => 'sokha', ...$from],
    ]], ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
}

function webLogin(string $sub, ?string $userId): void
{
    Socialite::fake('telegram', (new ProviderUser)->map(['id' => $sub, 'name' => 'Sokha', 'telegram_user_id' => $userId]));
    test()->get(route('social-login.callback', ['provider' => 'telegram', 'code' => 'code']));
    test()->assertAuthenticated();
}

test('phones and computers both use Telegram\'s own login', function (string $agent) {
    $this->get(route('social-login.redirect', 'telegram'), ['User-Agent' => $agent])
        ->assertRedirectContains('https://oauth.telegram.org/auth');
})->with([IPHONE, 'Mozilla/5.0 (Linux; Android 14) Mobile Safari', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)']);

test('a new customer gets an account and the next login finds it again', function () {
    webLogin('987', '555');
    $user = User::sole();
    expect($user->only(['telegram_id', 'telegram_user_id', 'is_admin']))->toBe(['telegram_id' => '987', 'telegram_user_id' => '555', 'is_admin' => false]);

    $this->post(route('logout'));
    webLogin('987', '555');
    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1);
});

test('a customer from before learns the second id at the next web login', function () {
    $user = User::factory()->create();
    $user->forceFill(['telegram_id' => '987'])->save();

    webLogin('987', '555');

    expect($user->refresh()->telegram_user_id)->toBe('555');
});

test('the webhook only believes telegram and only answers in private', function () {
    writeToBot('/start', secret: 'wrong')->assertNotFound();
    writeToBot('/start', chat: 'group')->assertOk()->assertExactJson(['ok' => true]);

    config(['services.telegram_bot.webhook_secret' => '']);
    writeToBot('/start', secret: '')->assertNotFound();
});

test('the bot answers with a button that opens the shop', function (string $text) {
    writeToBot($text)->assertOk()
        ->assertJson(['method' => 'sendMessage', 'chat_id' => 555])
        ->assertJsonPath('reply_markup.inline_keyboard.0.0.web_app.url', secure_url('/'));

    expect(secure_url('/'))->toStartWith('https://');
})->with(['/start', '/start abc', 'hello']);

test('the bot tells customers their telegram id', function () {
    writeToBot('/myid')->assertOk()
        ->assertJson(['method' => 'sendMessage', 'chat_id' => 555])
        ->assertJsonPath('reply_markup.inline_keyboard.0.0.copy_text.text', '555');
});

test('the bot tells customers how to contact the shop', function () {
    writeToBot('/contact')->assertOk()
        ->assertJson(['method' => 'sendMessage', 'chat_id' => 555])
        ->assertJsonPath('reply_markup.inline_keyboard.0.0.copy_text.text', '069297337');
});

test('the bot tells the delivery fees of the checkout', function () {
    config(['shop.delivery' => ['free_from' => 2000, 'free_products' => 3, 'fee_phnom_penh' => 125, 'fee_province' => 275]]);

    $reply = writeToBot('/delivery')->assertOk()
        ->assertJson(['method' => 'sendMessage', 'chat_id' => 555])
        ->assertJsonPath('reply_markup.inline_keyboard.0.0.web_app.url', secure_url('/'));

    expect($reply->json('text'))->toContain('$1.25', '$2.75', '$20.00', ' 3 ', 'J&T Express, Virak Buntham');
});

test('the bot tells the opening hours', function () {
    $reply = writeToBot('/hours')->assertOk()
        ->assertJson(['method' => 'sendMessage', 'chat_id' => 555])
        ->assertJsonPath('reply_markup.inline_keyboard.0.0.web_app.url', secure_url('/'));

    expect($reply->json('text'))->toContain('8:00 ព្រឹក – 8:00 យប់');
});

test('the command connects the bot, but does not replace another address', function (string $old, bool $works) {
    Http::preventStrayRequests();
    Http::fake([
        '*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'shop_bot']]),
        '*/getWebhookInfo' => Http::response(['ok' => true, 'result' => ['url' => $old]]),
        '*/setWebhook' => Http::response(['ok' => true, 'result' => true]),
    ]);

    $command = $this->artisan('telegram:connect', ['site' => 'https://shop.test/']);
    $works ? $command->assertSuccessful() : $command->assertFailed();
    $command->run();

    Http::assertSentCount($works ? 3 : 2);

    if ($works) {
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/botbot-token/setWebhook')
            && $request['url'] === 'https://shop.test/telegram/webhook' && $request['secret_token'] === 'hook-secret');
    }
})->with([['', true], ['https://other.test/hook', false]]);
