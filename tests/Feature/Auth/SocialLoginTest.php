<?php

use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Telegram\TelegramProvider;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;

beforeEach(function () {
    foreach (['google', 'telegram'] as $provider) {
        config(["services.{$provider}.client_id" => '12345', "services.{$provider}.client_secret" => 'secret']);
    }
});

/** Come back from Google or Telegram as this person. */
function loginWith(string $provider, array $person = [])
{
    $person += ['sub' => 'abc-1', 'name' => 'Dara', 'email' => null, 'email_verified' => true];

    Socialite::fake($provider, (new ProviderUser)->setRaw($person)->map([
        'id' => $person['sub'], 'name' => $person['name'], 'email' => $person['email'],
    ]));

    return test()->get(route('social-login.callback', ['provider' => $provider, 'code' => 'code']));
}

/** Let Telegram answer with an ID token signed by us. Returns the requests that were sent. */
function telegramAnswers(array $claims = [], bool $forged = false): ArrayObject
{
    $make = fn () => openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $key = $make();
    $public = openssl_pkey_get_details($key)['rsa'];

    $token = JWT::encode([
        'iss' => 'https://oauth.telegram.org', 'aud' => '12345', 'sub' => '987', 'name' => 'Sokha',
        'iat' => time(), 'exp' => time() + 3600, ...$claims,
    ], $forged ? $make() : $key, 'RS256', 'key-1');

    $sent = new ArrayObject;
    $stack = HandlerStack::create(new MockHandler([
        new Response(200, [], json_encode(['access_token' => 'token', 'id_token' => $token])),
        new Response(200, [], json_encode(['keys' => [[
            'kty' => 'RSA', 'kid' => 'key-1', 'alg' => 'RS256', 'use' => 'sig',
            'n' => JWT::urlsafeB64Encode($public['n']), 'e' => JWT::urlsafeB64Encode($public['e']),
        ]]])),
    ]));
    $stack->push(Middleware::history($sent));
    // Made when it is needed, so it sees the request of the test.
    Socialite::extend('telegram', fn () => Socialite::buildProvider(TelegramProvider::class, config('services.telegram'))
        ->setHttpClient(new Client(['handler' => $stack])));

    return $sent;
}

test('the login page is shown and phone login is gone', function () {
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->component('auth/social-login'));
    $this->post('/login/phone', ['phone' => '012345678'])->assertNotFound();
    $this->get('/auth/facebook/redirect')->assertNotFound();
});

test('the buttons go to the provider and ask to come back to the shop', function (string $provider, string $host) {
    $url = $this->get(route('social-login.redirect', $provider))->assertRedirect()->headers->get('Location');
    parse_str(parse_url($url, PHP_URL_QUERY), $query);

    expect(parse_url($url, PHP_URL_HOST))->toBe($host)
        ->and($query['redirect_uri'])->toBe(route('social-login.callback', $provider))
        ->and($query['client_id'])->toBe('12345')
        ->and($query['state'])->not->toBeEmpty();
})->with([['google', 'accounts.google.com'], ['telegram', 'oauth.telegram.org']]);

test('a provider without keys shows a message', function () {
    config(['services.google.client_id' => null]);

    $this->get(route('social-login.redirect', 'google'))->assertRedirect(route('login'))->assertSessionHasErrors('login');
});

test('a new customer gets an account and the next login finds it again', function (string $provider) {
    loginWith($provider)->assertRedirect(route('dashboard'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe('Dara')->and($user->is_admin)->toBeFalse()->and($user->password)->toBeNull()
        ->and($user->getAttribute("{$provider}_id"))->toBe('abc-1');

    $this->post(route('logout'));
    loginWith($provider, ['name' => 'New name']);
    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1);
})->with(['google', 'telegram']);

test('google joins an account with the same verified email', function () {
    $user = User::factory()->create(['email' => 'dara@example.com']);

    loginWith('google', ['email' => 'Dara@Example.com']);

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->google_id)->toBe('abc-1');
});

test('google does not join an account when the email is not proven', function (bool $google, bool $shop) {
    $user = User::factory()->create(['email' => 'dara@example.com', 'email_verified_at' => $shop ? now() : null]);

    loginWith('google', ['email' => 'dara@example.com', 'email_verified' => $google]);

    $this->assertAuthenticated();
    expect(auth()->id())->not->toBe($user->id)->and(auth()->user()->email)->toBeNull()
        ->and($user->refresh()->google_id)->toBeNull();
})->with([[false, true], [true, false]]);

test('cancelling or a wrong state does not log in', function (array $query) {
    $this->get(route('social-login.callback', ['provider' => 'google', ...$query]))
        ->assertRedirect(route('login'))->assertSessionHasErrors('login');
    $this->assertGuest();
})->with([[['error' => 'access_denied']], [['code' => 'code', 'state' => 'wrong']], [['code' => ['code']]]]);

test('an account with an authenticator app still needs that step', function () {
    $user = User::factory()->withTwoFactor()->create();
    $user->forceFill(['google_id' => 'abc-1'])->save();

    loginWith('google')->assertRedirect(route('two-factor.login'))->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('guests keep their cart and return to checkout', function () {
    $variant = ProductVariant::factory()->create(['stock' => 5]);
    $this->withSession(['cart' => [$variant->id => 2]])->get(route('checkout.create'));

    loginWith('telegram')->assertRedirect(route('checkout.create'))->assertSessionHas('cart', [$variant->id => 2]);
});

test('telegram logs in with a signed token', function () {
    $sent = telegramAnswers();

    $this->withSession(['state' => 'state', 'code_verifier' => 'verifier'])
        ->get(route('social-login.callback', ['provider' => 'telegram', 'code' => 'code', 'state' => 'state']))
        ->assertRedirect(route('dashboard'));

    expect(User::sole()->only(['telegram_id', 'name', 'email']))->toBe(['telegram_id' => '987', 'name' => 'Sokha', 'email' => null]);

    parse_str((string) $sent[0]['request']->getBody(), $body);
    expect($sent[0]['request']->getHeaderLine('Authorization'))->toBe('Basic '.base64_encode('12345:secret'))
        ->and($body)->toMatchArray(['code' => 'code', 'code_verifier' => 'verifier', 'client_id' => '12345'])
        ->not->toHaveKey('client_secret');
});

test('telegram logs in when our clock is slightly behind', function () {
    telegramAnswers(['iat' => time() + 30]);

    $this->withSession(['state' => 'state', 'code_verifier' => 'verifier'])
        ->get(route('social-login.callback', ['provider' => 'telegram', 'code' => 'code', 'state' => 'state']))
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
});

test('https from a proxy is only believed when the proxy is trusted', function (?string $proxies, string $scheme) {
    config(['trustedproxy.proxies' => $proxies, 'services.google.client_id' => null]);

    $url = $this->get('http://localhost/auth/google/redirect', ['X-Forwarded-Proto' => 'https'])->headers->get('Location');

    expect(parse_url($url, PHP_URL_SCHEME))->toBe($scheme);
})->with([[null, 'http'], ['*', 'https'], ['127.0.0.1', 'https'], ['10.0.0.1', 'http']]);

test('telegram tokens that are forged, expired or for another site are refused', function (array $claims, bool $forged) {
    $sent = telegramAnswers($claims, $forged);

    $this->withSession(['state' => 'state', 'code_verifier' => 'verifier'])
        ->get(route('social-login.callback', ['provider' => 'telegram', 'code' => 'code', 'state' => 'state']))
        ->assertSessionHasErrors('login');
    $this->assertGuest();
    // Both requests were sent, so the token itself was refused.
    expect($sent)->toHaveCount(2)->and(User::count())->toBe(0);
})->with([
    'forged' => [[], true],
    'expired' => [['exp' => 1000], false],
    'other site' => [['aud' => '999'], false],
    'other issuer' => [['iss' => 'https://example.com'], false],
    'no id' => [['sub' => ''], false],
]);

test('customers can save their profile without an email, admins cannot', function () {
    $this->actingAs(User::factory()->create(['email' => null, 'password' => null]))
        ->patch(route('profile.update'), ['name' => 'Dara', 'email' => ''])->assertSessionHasNoErrors();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('profile.update'), ['name' => 'Dara', 'email' => ''])->assertSessionHasErrors('email');
});

test('an account without a password cannot be opened with an empty one', function () {
    User::factory()->admin()->create(['email' => 'dara@example.com', 'password' => null]);

    foreach (['', 'password'] as $password) {
        $this->post(route('login.store'), ['email' => 'dara@example.com', 'password' => $password]);
        $this->assertGuest();
    }
});
