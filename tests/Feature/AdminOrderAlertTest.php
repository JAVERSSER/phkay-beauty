<?php

use App\Actions\Orders\SettlePayment;
use App\Enums\OrderStatus;
use App\Enums\Province;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\DeliveryFee;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.telegram_bot.token' => 'bot-token',
        'services.telegram_bot.admin_chats' => '111, -222',
        'services.payway' => ['url' => 'https://payway.test', 'merchant_id' => 'shop', 'api_key' => 'secret', 'callback_url' => null, 'simulate' => false],
    ]);
    Http::preventStrayRequests();
    $this->withoutDefer();
});

/** Places an order of one $5.00 item, paid in cash or with ABA. */
function placeOrderForAlert(string $paymentMethod): Order
{
    $variant = ProductVariant::factory()->create(['price' => 500, 'stock' => 5]);
    $variant->product->update(['name' => 'River Mist']);

    test()->actingAs(User::factory()->create())->withSession(['cart' => [$variant->id => 2]])->post(route('checkout.store'), [
        'name' => 'Dara', 'phone' => '012 345 678', 'address' => '12 Street 100', 'city' => 'Phnom Penh', 'note' => 'Call first',
        'total' => 1000 + DeliveryFee::for(Province::PhnomPenh, 1000, 1), 'payment_method' => $paymentMethod, 'terms' => '1',
    ])->assertSessionHasNoErrors();

    return Order::sole();
}

/** @return list<Request> */
function sentAlerts(): array
{
    return Http::recorded(fn (Request $request) => str_contains($request->url(), 'api.telegram.org'))->map(fn ($pair) => $pair[0])->values()->all();
}

test('every admin chat hears about a new cash order', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

    $order = placeOrderForAlert('cash');

    $alerts = sentAlerts();
    expect($alerts)->toHaveCount(2)
        ->and(array_map(fn (Request $request) => $request['chat_id'], $alerts))->toBe(['111', '-222'])
        ->and($alerts[0]->url())->toBe('https://api.telegram.org/botbot-token/sendMessage');
    expect($alerts[0]['text'])
        ->toContain("New order #{$order->id}")
        ->toContain('Dara · 012 345 678')
        ->toContain('12 Street 100, Phnom Penh')
        ->toContain('Note: Call first')
        ->toContain('• 2 × River Mist')
        ->toContain('Cash on delivery')
        ->toContain(route('admin.orders.show', $order));
});

test('an online order is announced only once it is paid', function () {
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true]),
        'payway.test/api/payment-gateway/v1/payments/generate-qr' => ['qrString' => 'KHQR', 'abapay_deeplink' => 'abamobilebank://pay', 'status' => ['code' => '0']],
        // Paid, with the whole amount.
        'payway.test/api/payment-gateway/v1/payments/check-transaction-2' => fn () => Http::response(['data' => ['payment_status_code' => 0, 'original_amount' => Order::sole()->total / 100], 'status' => ['code' => '00']]),
    ]);

    $order = placeOrderForAlert('aba');
    expect(sentAlerts())->toBe([]);

    app(SettlePayment::class)->handle($order->payment);
    // Asking again must not send it twice.
    app(SettlePayment::class)->handle($order->payment);

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and(sentAlerts())->toHaveCount(2)
        ->and(sentAlerts()[0]['text'])->toContain('Paid with ABA');
});

test('money that arrives after a cancel asks for a refund', function () {
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true]),
        'payway.test/*' => ['data' => ['payment_status_code' => 0, 'original_amount' => 10.00], 'status' => ['code' => '00']],
    ]);
    $order = orderFor(User::factory()->create());
    $payment = $order->payment()->create(Payment::newAttempt() + ['qr' => 'KHQR']);
    $order->update(['status' => OrderStatus::Cancelled]);

    // As if PayWay told us late, so the order no longer waits for it.
    (fn () => $this->markPaid($payment))->call(app(SettlePayment::class));

    expect(sentAlerts())->toHaveCount(2)
        ->and(sentAlerts()[0]['text'])->toContain("Refund ABA payment {$payment->tran_id}");
});

test('without a chat or a token nothing is sent', function (array $settings) {
    config($settings);
    Http::fake();

    placeOrderForAlert('cash');

    Http::assertNothingSent();
})->with([
    'no chat' => [['services.telegram_bot.admin_chats' => null]],
    'no token' => [['services.telegram_bot.token' => null]],
]);

test('the order is placed even when Telegram fails', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'chat not found'], 400)]);

    placeOrderForAlert('cash');

    expect(Order::count())->toBe(1);
});

test('the bot tells a chat its number', function () {
    config(['services.telegram_bot.webhook_secret' => 'hook-secret']);

    $this->postJson(route('telegram.webhook'), ['message' => ['text' => '/chatid@shop_bot', 'from' => ['id' => 5], 'chat' => ['id' => -1001234, 'type' => 'supergroup']]], ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret'])
        ->assertOk()
        ->assertJsonPath('method', 'sendMessage')
        ->assertJsonPath('chat_id', -1001234)
        ->assertJsonPath('reply_markup.inline_keyboard.0.0.copy_text.text', '-1001234');
});
