<?php

use App\Actions\Orders\SettlePayment;
use App\Enums\OrderStatus;
use App\Exceptions\PayWayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['services.payway' => [
        'url' => 'https://payway.test', 'merchant_id' => 'shop', 'api_key' => 'secret', 'callback_url' => null, 'simulate' => false,
    ]]);
    Http::preventStrayRequests();
});

/** What PayWay answers to "did the money arrive?". */
function checkAnswer(int $status, float $amount = 10.00): array
{
    return ['data' => ['payment_status_code' => $status, 'original_amount' => $amount], 'status' => ['code' => '00', 'message' => 'Success!']];
}

/** @param  array<string, mixed>  $answers  [endpoint => answer] */
function fakePayWay(array $answers): void
{
    Http::fake(collect($answers)->mapWithKeys(fn ($answer, $path) => ["payway.test/api/payment-gateway/v1/payments/{$path}" => $answer])->all());
}

/** An unpaid $10.00 order with a QR code. Its two items left 3 in stock. */
function unpaidOrder(?User $user = null): Order
{
    $order = orderFor($user ?? User::factory()->create());
    ProductVariant::query()->update(['stock' => 3]);
    $order->payment()->create(Payment::newAttempt() + ['qr' => 'KHQR', 'deeplink' => 'abamobilebank://pay']);

    return $order;
}

function payOnline(User $user): void
{
    $variant = ProductVariant::factory()->create(['price' => 1000, 'stock' => 5]);

    test()->actingAs($user)->withSession(['cart' => [$variant->id => 1]])->post(route('checkout.store'), [
        'name' => 'Dara', 'phone' => '012 345 678', 'address' => '12 Street 100', 'city' => 'Phnom Penh', 'total' => 1000, 'payment_method' => 'aba', 'terms' => '1',
    ])->assertSessionHasNoErrors()->assertRedirect(route('orders.show', Order::sole()));
}

test('paying online asks PayWay for a signed QR code and shows it', function () {
    $this->freezeTime();
    fakePayWay([
        'generate-qr' => ['qrString' => 'KHQR', 'abapay_deeplink' => 'abamobilebank://pay', 'status' => ['code' => '0']],
        'check-transaction-2' => checkAnswer(2),
    ]);
    $user = User::factory()->create();

    payOnline($user);

    $payment = Payment::sole();
    Http::assertSent(function (Request $request) use ($payment) {
        $time = now('UTC')->format('YmdHis');
        $signed = "{$time}shop{$payment->tran_id}10.00purchaseabapay_khqrUSD15template3_color";

        return $request['amount'] === '10.00'
            && $request['req_time'] === $time
            && $request['hash'] === base64_encode(hash_hmac('sha512', $signed, 'secret', true));
    });
    expect(strlen($payment->tran_id))->toBeLessThanOrEqual(20);

    $this->get(route('orders.show', $payment->order))->assertInertia(fn (Assert $page) => $page
        ->where('payment.paid_at', null)
        ->where('payment.deeplink', 'abamobilebank://pay')
        ->where('qr', fn (string $qr) => str_starts_with($qr, 'data:image/svg+xml;base64,')));
});

test('the order page notices the payment', function () {
    $user = User::factory()->create();
    $order = unpaidOrder($user);
    fakePayWay(['check-transaction-2' => checkAnswer(0)]);

    $this->actingAs($user)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->whereNot('payment.paid_at', null)->where('qr', null));

    // A paid order is never checked again.
    $this->get(route('orders.show', $order));
    Http::assertSentCount(1);
});

test('only the customer who paid can see the receipt', function () {
    $user = User::factory()->create();
    $order = unpaidOrder($user);

    $this->get(route('orders.receipt', $order))->assertRedirect(route('login'));
    $this->actingAs($user)->get(route('orders.receipt', $order))->assertNotFound();

    $order->payment->update(['paid_at' => now()]);

    $this->get(route('orders.receipt', $order))->assertInertia(fn (Assert $page) => $page
        ->component('shop/receipt')
        ->where('order.total', 1000)
        ->has('order.items', 1)
        ->where('payment.tran_id', $order->payment->tran_id)
        ->whereNot('payment.paid_at', null));
    $this->actingAs(User::factory()->create())->get(route('orders.receipt', $order))->assertNotFound();
});

test('a cash order has no receipt', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('orders.receipt', orderFor($user)))->assertNotFound();
});

test('a wrong amount or an unclear answer never counts as paid', function (mixed $answer) {
    $order = unpaidOrder();
    $order->payment->update(['expires_at' => now()->subMinute()]);
    fakePayWay(['*' => $answer]);

    expect(fn () => app(SettlePayment::class)->handle($order->payment))->toThrow(PayWayException::class);
    expect($order->payment->refresh()->paid_at)->toBeNull()
        ->and($order->refresh()->status)->toBe(OrderStatus::Pending);
})->with([
    'wrong amount' => [fn () => checkAnswer(0, 0.01)],
    'refused signature' => [fn () => Http::response(['status' => ['code' => 5, 'message' => 'wrong hash']], 403)],
    'no status code' => [fn () => ['data' => [], 'status' => ['code' => '00']]],
    'not json' => [fn () => Http::response('<h1>Error</h1>', 502)],
    'no connection' => [fn () => Http::failedConnection()],
]);

test('a forged callback cannot mark an order as paid', function () {
    $order = unpaidOrder();
    fakePayWay(['check-transaction-2' => checkAnswer(2)]);

    $this->postJson(route('payway.callback'), ['tran_id' => $order->payment->tran_id, 'status' => '0'])->assertOk();
    $this->postJson(route('payway.callback'), ['tran_id' => ['x']])->assertOk();

    expect($order->payment->refresh()->paid_at)->toBeNull();
});

test('a real callback marks the order as paid and confirmed', function () {
    $order = unpaidOrder();
    fakePayWay(['check-transaction-2' => checkAnswer(0)]);

    $this->postJson(route('payway.callback'), ['tran_id' => $order->payment->tran_id])->assertOk();

    expect($order->payment->refresh()->paid_at)->not->toBeNull()
        ->and($order->refresh()->status)->toBe(OrderStatus::Confirmed);
});

test('unpaid orders are closed and cancelled after the time limit, once', function () {
    $order = unpaidOrder();
    fakePayWay(['check-transaction-2' => checkAnswer(2), 'close-transaction' => ['status' => ['code' => '00']]]);

    $this->artisan('payments:settle')->assertSuccessful();
    expect($order->refresh()->status)->toBe(OrderStatus::Pending);

    $this->travel(Payment::MINUTES + 1)->minutes();
    $this->artisan('payments:settle')->assertSuccessful();
    $this->artisan('payments:settle')->assertSuccessful();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(ProductVariant::sole()->stock)->toBe(5);
});

test('money that arrives at the last moment saves the order', function () {
    $order = unpaidOrder();
    $order->payment->update(['expires_at' => now()->subMinute()]);
    fakePayWay([
        'check-transaction-2' => Http::sequence([checkAnswer(2), checkAnswer(0)]),
        'close-transaction' => Http::response(['status' => ['code' => 9]], 400),
    ]);

    $this->artisan('payments:settle');

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($order->payment->refresh()->paid_at)->not->toBeNull()
        ->and(ProductVariant::sole()->stock)->toBe(3);
});

test('when PayWay is down the order stays and the customer can try again', function () {
    $user = User::factory()->create();
    $down = true;
    fakePayWay(['*' => function () use (&$down) {
        return $down ? Http::response('', 503) : Http::response(['qrString' => 'KHQR', 'status' => ['code' => '0']]);
    }]);

    payOnline($user);
    $order = Order::sole();
    $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('qr', null));
    $firstId = $order->payment->tran_id;

    $down = false;
    $this->actingAs(User::factory()->create())->post(route('orders.payment', $order))->assertNotFound();
    $this->actingAs($user)->post(route('orders.payment', $order))->assertRedirect(route('orders.show', $order));

    expect($order->payment->refresh()->qr)->toBe('KHQR')->and($order->payment->tran_id)->not->toBe($firstId);
});

test('admins cannot confirm an unpaid order, and cancelling closes the QR code', function () {
    $order = unpaidOrder();
    fakePayWay(['check-transaction-2' => checkAnswer(2), 'close-transaction' => ['status' => ['code' => '00']]]);
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.orders.update', $order), ['status' => 'confirmed'])->assertSessionHasErrors('status');
    $this->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), 'close-transaction'));
});

test('an admin cannot cancel an order the customer has just paid', function () {
    $order = unpaidOrder();
    fakePayWay(['check-transaction-2' => checkAnswer(0)]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasErrors('status');

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed);
});

test('a customer can cancel their own unpaid order, once', function () {
    $user = User::factory()->create();
    $order = unpaidOrder($user);
    fakePayWay(['check-transaction-2' => checkAnswer(2), 'close-transaction' => ['status' => ['code' => '00']]]);

    $this->post(route('orders.cancel', $order))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post(route('orders.cancel', $order))->assertNotFound();
    expect($order->refresh()->status)->toBe(OrderStatus::Pending);

    $this->actingAs($user)->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));
    $this->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(ProductVariant::sole()->stock)->toBe(5);
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), 'close-transaction'));
});

test('a customer can cancel an order that never got a QR code', function () {
    $user = User::factory()->create();
    $order = unpaidOrder($user);
    $order->payment->update(['qr' => null]);

    $this->actingAs($user)->post(route('orders.cancel', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);
});

test('a customer cannot cancel when the money arrived or ABA is down', function (mixed $answer, OrderStatus $status) {
    $user = User::factory()->create();
    $order = unpaidOrder($user);
    fakePayWay(['*' => $answer]);

    $this->actingAs($user)->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe($status)
        ->and(ProductVariant::sole()->stock)->toBe(3);
})->with([
    'just paid' => [fn () => checkAnswer(0), OrderStatus::Confirmed],
    'ABA is down' => [fn () => Http::failedConnection(), OrderStatus::Pending],
]);

test('a customer cannot cancel a paid order', function () {
    $user = User::factory()->create();
    $order = unpaidOrder($user);
    $order->payment->update(['paid_at' => now()]);

    $this->actingAs($user)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('canCancel', false));
    $this->post(route('orders.cancel', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

test('a customer can cancel a pending cash order, once', function () {
    $user = User::factory()->create();
    $order = orderFor($user);
    ProductVariant::query()->update(['stock' => 3]);

    $this->actingAs($user)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('canCancel', true));
    $this->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));
    $this->post(route('orders.cancel', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(ProductVariant::sole()->stock)->toBe(5);
});

test('a customer cannot cancel a cash order after it is confirmed', function (OrderStatus $status) {
    $user = User::factory()->create();
    $order = orderFor($user);
    $order->update(['status' => $status]);

    $this->actingAs($user)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('canCancel', false));
    $this->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe($status);
})->with([OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered]);

test('online payment is not offered without an ABA account', function () {
    config(['services.payway.merchant_id' => null]);
    $variant = ProductVariant::factory()->create(['stock' => 5]);

    $this->actingAs(User::factory()->create())->withSession(['cart' => [$variant->id => 1]]);
    $this->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->where('canPayOnline', false));
    $this->post(route('checkout.store'), ['payment_method' => 'aba'])->assertSessionHasErrors('payment_method');
});

test('the simulator pays an order through the link in its QR code', function () {
    config(['services.payway.simulate' => true]);
    $user = User::factory()->create();
    payOnline($user);
    $payment = Payment::sole();

    // The phone that scans is not logged in.
    auth()->logout();
    $this->get(route('payway.simulator', $payment->tran_id))->assertForbidden();
    $this->get($payment->qr)->assertInertia(fn (Assert $page) => $page->component('shop/simulated-payment')->where('state', 'open'));
    expect($payment->refresh()->paid_at)->toBeNull();
    $this->post($payment->qr)->assertRedirect();

    expect($payment->refresh()->paid_at)->not->toBeNull();
});

test('the simulator does not exist in production', function () {
    config(['services.payway.simulate' => true]);
    $order = unpaidOrder();
    $url = URL::signedRoute('payway.simulator', $order->payment->tran_id);
    app()->detectEnvironment(fn () => 'production');

    $this->get($url)->assertNotFound();
    $this->withoutMiddleware(PreventRequestForgery::class)->post($url)->assertNotFound();

    expect($order->payment->refresh()->paid_at)->toBeNull();
});

test('the payment check can be called from outside, only with the secret', function () {
    fakePayWay(['close-transaction' => ['status' => ['code' => '00']], 'check-transaction-2' => checkAnswer(7)]);
    $order = unpaidOrder();
    $order->payment->update(['expires_at' => now()->subMinute()]);

    // Not even an empty secret works while none is set.
    $this->withToken('')->postJson(route('cron.payments'))->assertNotFound();

    config(['services.cron.secret' => 'right']);
    $this->withToken('wrong')->postJson(route('cron.payments'))->assertNotFound();
    expect($order->refresh()->status)->toBe(OrderStatus::Pending);

    $this->withToken('right')->postJson(route('cron.payments'))->assertOk();
    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);
});
