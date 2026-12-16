<?php

use App\Exceptions\SmsException;
use App\Services\Sms\PlasGate;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// The login uses Telegram now. This keeps the SMS sender ready to switch back to.
beforeEach(function () {
    config(['services.plasgate' => ['url' => 'https://plasgate.test', 'private_key' => 'my-private', 'secret' => 'my-secret', 'sender' => 'Shop']]);
    Http::preventStrayRequests();
});

test('a text message is sent', function () {
    Http::fake(['plasgate.test/*' => Http::response(['message_id' => '1'])]);

    app(PlasGate::class)->send('+85512345678', 'Hello');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://plasgate.test/rest/send?private_key=my-private'
        && $request->hasHeader('X-Secret', 'my-secret')
        && $request->data() === ['to' => '85512345678', 'sender' => 'Shop', 'content' => 'Hello']);
});

test('a failed message gives the reason without our keys', function (Closure $answer, string $reason) {
    Http::fake(['plasgate.test/*' => $answer]);

    expect(fn () => app(PlasGate::class)->send('+85512345678', 'Hello'))
        ->toThrow(function (SmsException $exception) use ($reason) {
            expect($exception->getMessage())->toContain($reason)
                ->not->toContain('my-private')->not->toContain('my-secret');
        });
})->with([
    'refused' => [fn () => Http::response(['message' => 'Bad sender for my-private my-secret'], 400), 'Bad sender'],
    'offline' => [fn () => throw new ConnectionException('timeout for private_key=my-private'), 'could not be reached'],
]);
