<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;

const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1';

beforeEach(function () {
    config([
        'services.telegram.client_id' => '12345', 'services.telegram.client_secret' => 'secret',
        'services.telegram_bot' => ['username' => 'shop_bot', 'webhook_secret' => 'hook-secret', 'token' => 'bot-token'],
    ]);
});

/** Press the button on a phone. Returns the token in the link to the bot. */
function startOnPhone(): string
{
    test()->get(route('social-login.redirect', 'telegram'), ['User-Agent' => IPHONE])->assertRedirect(route('telegram-login.code'));
    $url = test()->get(route('telegram-login.code'))
        ->assertInertia(fn (Assert $page) => $page->component('auth/telegram-code'))->inertiaProps('url');
    expect($url)->toStartWith('https://t.me/shop_bot?start=');

    // Telegram allows at most 64 of these characters.
    return tap(str($url)->after('start=')->value(), fn (string $token) => expect($token)->toMatch('/^[A-Za-z0-9_-]{1,64}$/'));
}

function writeToBot(string $text, array $from = [], string $chat = 'private', string $secret = 'hook-secret'): TestResponse
{
    return test()->postJson(route('telegram.webhook'), ['update_id' => 1, 'message' => [
        'text' => $text, 'chat' => ['id' => 1, 'type' => $chat],
        'from' => ['id' => 555, 'first_name' => 'Sokha', 'last_name' => 'Chan', 'username' => 'sokha', ...$from],
    ]], ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
}

/** The address of the Log in button the bot sends. */
function botLink(string $token, array $from = []): ?string
{
    return writeToBot("/start {$token}", $from)->assertOk()->json('reply_markup.inline_keyboard.0.0.url');
}

function webLogin(string $sub, ?string $userId): void
{
    Socialite::fake('telegram', (new ProviderUser)->map(['id' => $sub, 'name' => 'Sokha', 'telegram_user_id' => $userId]));
    test()->get(route('social-login.callback', ['provider' => 'telegram', 'code' => 'code']));
    test()->assertAuthenticated();
}

test('only phones use the bot, and only when it is set up', function () {
    $location = fn (string $agent) => $this->get(route('social-login.redirect', 'telegram'), ['User-Agent' => $agent])->headers->get('Location');

    expect($location('Mozilla/5.0 (Linux; Android 14) Mobile Safari'))->toBe(route('telegram-login.code'))
        ->and($location('Mozilla/5.0 (Windows NT 10.0; Win64; x64)'))->toStartWith('https://oauth.telegram.org/');

    config(['services.telegram_bot.webhook_secret' => null]);
    expect($location(IPHONE))->toStartWith('https://oauth.telegram.org/');
});

test('a phone whose browser says it is a computer uses the bot too', function () {
    config(['app.url' => 'https://shop.test']);
    $computer = ['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Version/18.0 Safari/605.1.15'];

    $this->get('https://www.shop.test/auth/telegram/redirect?phone=1', $computer)
        ->assertRedirect('https://shop.test/auth/telegram/redirect?moved=1&phone=1');
    $this->get('https://shop.test/auth/telegram/redirect?moved=1&phone=1', $computer)
        ->assertRedirect('https://shop.test/login/telegram');
});

test('a new customer gets an account and the next login finds it again', function () {
    $this->get(botLink(startOnPhone()))->assertRedirect(route('products.index'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->only(['telegram_user_id', 'telegram_id', 'name', 'telegram_username', 'is_admin']))
        ->toBe(['telegram_user_id' => '555', 'telegram_id' => null, 'name' => 'Sokha Chan', 'telegram_username' => 'sokha', 'is_admin' => false]);

    $this->post(route('logout'));
    $this->get(botLink(startOnPhone()));
    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1);
});

test('the phone and the computer open the same account', function (bool $phoneFirst) {
    $phone = fn () => $this->get(botLink(startOnPhone()))->assertSessionHasNoErrors();
    $computer = fn () => webLogin('987', '555');

    foreach ($phoneFirst ? [$phone, $computer, $phone] : [$computer, $phone, $computer] as $login) {
        $login();
        $this->post(route('logout'));
    }

    expect(User::sole()->only(['telegram_id', 'telegram_user_id']))->toBe(['telegram_id' => '987', 'telegram_user_id' => '555']);
})->with([true, false]);

test('a customer from before learns the second id at the next web login', function () {
    $user = User::factory()->create();
    $user->forceFill(['telegram_id' => '987'])->save();

    webLogin('987', '555');

    expect($user->refresh()->telegram_user_id)->toBe('555');
});

test('an old, used or replaced login button is refused', function () {
    $link = botLink(startOnPhone());
    $this->travel(11)->minutes();
    $this->get($link)->assertRedirect(route('login'))->assertSessionHasErrors('login');

    $token = startOnPhone();
    $old = botLink($token);
    $link = botLink($token);
    $this->get($old)->assertSessionHasErrors('login');
    $this->get($link)->assertSessionHasNoErrors();
    $this->assertAuthenticated();
    $this->post(route('logout'));
    $this->get($link)->assertSessionHasErrors('login');
    $this->get(route('telegram-login.link', 'made-up'))->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('the button logs in the browser that opens it, not the one that started', function () {
    $token = startOnPhone();
    $link = botLink($token);

    // Somebody else started and sent the link to the bot to a customer: pressing Start
    // gives that somebody nothing, and the code page sends nobody on.
    $this->get(route('telegram-login.code'))->assertOk();
    $this->assertGuest();

    // The customer's own browser, inside Telegram, opens the button.
    $this->flushSession();
    $this->get($link)->assertRedirect(route('products.index'));
    $this->assertAuthenticated();
});

test('a link belongs to the first person who uses it', function () {
    $token = startOnPhone();

    expect(botLink($token))->toStartWith(url('login/telegram').'/')->and(botLink($token, ['id' => 666]))->toBeNull();
});

test('the webhook only believes telegram and only answers in private', function () {
    $token = startOnPhone();

    writeToBot("/start {$token}", secret: 'wrong')->assertNotFound();
    writeToBot("/start {$token}", chat: 'group')->assertOk()->assertExactJson(['ok' => true]);
    writeToBot('hello')->assertOk()->assertExactJson(['ok' => true]);
    writeToBot('/start')->assertOk()->assertJson(['method' => 'sendMessage', 'chat_id' => 555])->assertJsonMissingPath('reply_markup');

    config(['services.telegram_bot.webhook_secret' => '']);
    writeToBot("/start {$token}", secret: '')->assertNotFound();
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
