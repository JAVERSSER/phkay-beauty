<?php

use App\Exceptions\LoginCodeException;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\LoginCode;
use App\Services\PhoneNumber;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['services.telegram_gateway' => ['url' => 'https://gateway.test', 'token' => 'secret-token']]);
    Http::preventStrayRequests();
    Http::fake(['gateway.test/*' => Http::response(['ok' => true, 'result' => ['request_id' => '1']])]);
});

/** Ask for a code and read it from the Telegram message. */
function codeFor(string $phone): string
{
    test()->post(route('phone-login.store'), ['phone' => $phone])->assertRedirect(route('phone-login.code'));

    return Http::recorded()->last()[0]['code'];
}

function wrong(string $code): string
{
    return $code === '000000' ? '111111' : '000000';
}

test('cambodian mobile numbers get one form', function (string $input, ?string $phone) {
    expect(PhoneNumber::normalize($input))->toBe($phone);
})->with([
    ['012 345 678', '+85512345678'], ['+855 12 345 678', '+85512345678'], ['+855 (0)12-345-678', '+85512345678'],
    ['0085512345678', '+85512345678'], ['12345678', '+85512345678'], ['096 123 4567', '+855961234567'],
    ['០១២ ៣៤៥ ៦៧៨', '+85512345678'], ['085 512 345', '+85585512345'],
    ['+1 202 555 0123', null], ['023 456 789', null], ['012', null], ['hello', null],
]);

test('a new phone gets an account and the next login finds it again', function () {
    $code = codeFor('012 345 678');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://gateway.test/sendVerificationMessage'
        && $request->hasHeader('Authorization', 'Bearer secret-token')
        && $request['phone_number'] === '+85512345678' && $request['ttl'] === 300);
    $this->get(route('phone-login.code'))->assertInertia(fn (Assert $page) => $page
        ->component('auth/phone-code')->where('phone', '+85512345678'));

    $this->post(route('phone-login.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->only(['phone', 'name', 'email', 'password', 'is_admin']))
        ->toBe(['phone' => '+85512345678', 'name' => '+85512345678', 'email' => null, 'password' => null, 'is_admin' => false]);

    $this->post(route('logout'));
    $this->travel(2)->minutes();
    $this->post(route('phone-login.verify'), ['code' => codeFor('+85512345678')]);
    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1);
});

test('a wrong, old or used code is refused', function () {
    $code = codeFor('012345678');
    $this->post(route('phone-login.verify'), ['code' => wrong($code)])->assertSessionHasErrors('code');

    $this->travel(6)->minutes();
    $this->post(route('phone-login.verify'), ['code' => $code])->assertSessionHasErrors('code');

    $code = codeFor('012345678');
    $this->post(route('phone-login.verify'), ['code' => $code])->assertSessionHasNoErrors();
    $this->post(route('logout'));
    $this->post(route('phone-login.verify'), ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('a new code replaces the old one', function () {
    $old = codeFor('012345678');
    $this->travel(61)->seconds();

    do {
        $new = codeFor('012345678');
        $this->travel(61)->seconds();
    } while ($new === $old);

    $this->post(route('phone-login.verify'), ['code' => $old])->assertSessionHasErrors('code');
    $this->post(route('phone-login.verify'), ['code' => $new])->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});

test('after five wrong tries the right code is refused too', function () {
    $code = codeFor('012345678');

    foreach (range(1, 5) as $try) {
        $this->post(route('phone-login.verify'), ['code' => wrong($code)]);
    }

    $this->post(route('phone-login.verify'), ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('a code does not work in another browser', function () {
    $code = codeFor('012345678');
    $this->flushSession();

    $this->get(route('phone-login.code'))->assertRedirect(route('login'));
    $this->post(route('phone-login.verify'), ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('messages are limited for each phone and address', function () {
    codeFor('012345678');
    $this->post(route('phone-login.store'), ['phone' => '+855 12 345 678'])->assertSessionHasErrors('phone');
    Http::assertSentCount(1);

    foreach (range(1, 4) as $message) {
        $this->travel(61)->seconds();
        codeFor('012345678');
    }
    $this->travel(61)->seconds();
    $this->post(route('phone-login.store'), ['phone' => '012345678'])->assertSessionHasErrors('phone');

    foreach (range(1, 15) as $number) {
        codeFor('0967'.str_pad((string) $number, 6, '0', STR_PAD_LEFT));
    }
    $this->post(route('phone-login.store'), ['phone' => '010345678'])->assertSessionHasErrors('phone');
    Http::assertSentCount(20);
});

test('other numbers are refused without a message', function () {
    $this->post(route('phone-login.store'), ['phone' => '+12025550123'])->assertSessionHasErrors('phone');
    Http::assertNothingSent();
});

test('a failed message shows an error and keeps the token out of the log', function (Closure $answer) {
    Exceptions::fake();
    config(['services.telegram_gateway.url' => 'https://broken.test']);
    Http::fake(['broken.test/*' => $answer]);

    $this->post(route('phone-login.store'), ['phone' => '012345678'])->assertSessionHasErrors('phone');
    $this->get(route('phone-login.code'))->assertRedirect(route('login'));
    Exceptions::assertReported(fn (LoginCodeException $exception) => ! str_contains((string) $exception, 'secret-token'));
})->with([
    'broken' => [fn () => Http::response('no', 500)],
    'no telegram' => [fn () => Http::response(['ok' => false, 'error' => 'PHONE_NUMBER_NOT_FOUND'])],
    'offline' => [fn () => throw new ConnectionException('timeout for https://broken.test/sendVerificationMessage')],
]);

test('without a token phone login is closed, except on a developer computer', function () {
    config(['services.telegram_gateway.token' => null]);
    $this->post(route('phone-login.store'), ['phone' => '012345678'])->assertSessionHasErrors('phone');

    app()->detectEnvironment(fn () => 'local');
    $this->withoutMiddleware(PreventRequestForgery::class)
        ->post(route('phone-login.store'), ['phone' => '012345678'])->assertRedirect(route('phone-login.code'));
    Http::assertNothingSent();
});

test('an account with an authenticator app still needs that step', function () {
    $user = User::factory()->withTwoFactor()->create(['phone' => '+85512345678']);

    $this->post(route('phone-login.verify'), ['code' => codeFor('012345678')])
        ->assertRedirect(route('two-factor.login'))->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('guests return to checkout with their cart', function () {
    $variant = ProductVariant::factory()->create(['stock' => 5]);
    $this->withSession(['cart' => [$variant->id => 2]])->get(route('checkout.create'));

    $this->post(route('phone-login.verify'), ['code' => codeFor('012345678')])
        ->assertRedirect(route('checkout.create'))->assertSessionHas('cart', [$variant->id => 2]);
});

test('the fake phone logs in with the fixed code and sends no message', function () {
    config(['services.fake_phone' => ['number' => '+85510000000', 'code' => '123456']]);

    // Asking twice in a row is fine: nothing is sent.
    foreach (range(1, 2) as $ignored) {
        $this->post(route('phone-login.store'), ['phone' => '010 000 000'])->assertRedirect(route('phone-login.code'));
    }
    $this->post(route('phone-login.verify'), ['code' => '123456'])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
    Http::assertNothingSent();
});

test('the fake phone gets a real message on the real site', function () {
    config(['services.fake_phone' => ['number' => '+85510000000', 'code' => '123456']]);
    app()->detectEnvironment(fn () => 'production');

    app(LoginCode::class)->send('+85510000000');

    Http::assertSentCount(1);
});

test('with the fake number any, every phone logs in with the fixed code and gets its own account', function () {
    config(['services.fake_phone' => ['number' => 'any', 'code' => '123456']]);

    foreach (['012 345 678', '096 123 4567'] as $phone) {
        $this->post(route('phone-login.store'), ['phone' => $phone])->assertRedirect(route('phone-login.code'));
        $this->post(route('phone-login.verify'), ['code' => '123456'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::query()->where('phone', PhoneNumber::normalize($phone))->sole());
        $this->post(route('logout'));
    }

    Http::assertNothingSent();
});

test('the fake number any changes nothing on the real site', function () {
    config(['services.fake_phone' => ['number' => 'any', 'code' => '123456']]);
    app()->detectEnvironment(fn () => 'production');

    expect(app(LoginCode::class)->isFake('+85512345678'))->toBeFalse();
    app(LoginCode::class)->send('+85512345678');

    Http::assertSentCount(1);
});
