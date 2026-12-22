<?php

use App\Enums\OrderStatus;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('the to do list shows the oldest waiting orders first', function () {
    $this->travel(-3)->days();
    $old = orderFor(User::factory()->create());
    $this->travelBack();
    $new = orderFor(User::factory()->create());
    $packing = orderFor(User::factory()->create());
    $packing->update(['status' => OrderStatus::Packing]);
    orderFor(User::factory()->create())->update(['status' => OrderStatus::Shipped]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 3)
            ->where('orders.data.0.id', $old->id)
            ->where('orders.data.1.id', $new->id)
            ->where('orders.data.2.id', $packing->id));

    // The other lists keep the newest first.
    $this->get(route('admin.orders.index', ['status' => 'all']))->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 4)->where('orders.data.3.id', $old->id));
});

test('several orders move one step forward together', function () {
    $orders = collect(range(1, 3))->map(fn () => orderFor(User::factory()->create()));
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.orders.batch'), ['ids' => $orders->pluck('id')->all(), 'status' => 'confirmed'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.message', '3 orders are now confirmed.');

    foreach ($orders as $order) {
        expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
            ->and($order->updates()->sole()->status)->toBe(OrderStatus::Confirmed);
    }
});

test('orders that cannot take the step are skipped and named', function () {
    $ready = orderFor(User::factory()->create());
    $shipped = orderFor(User::factory()->create());
    $shipped->update(['status' => OrderStatus::Shipped]);
    $unpaid = orderFor(User::factory()->create());
    $unpaid->payment()->create(Payment::newAttempt() + ['qr' => 'KHQR']);
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.orders.batch'), ['ids' => [$ready->id, $shipped->id, $unpaid->id], 'status' => 'confirmed'])
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', "Order #{$ready->id} is now confirmed. Not changed: #{$shipped->id}: This order is shipped and cannot become confirmed. #{$unpaid->id}: The customer has not paid this order yet.");

    expect($ready->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($shipped->refresh()->status)->toBe(OrderStatus::Shipped)
        ->and($unpaid->refresh()->status)->toBe(OrderStatus::Pending);
});

test('orders are not cancelled in bulk', function () {
    $order = orderFor(User::factory()->create());
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.orders.batch'), ['ids' => [$order->id], 'status' => 'cancelled'])->assertSessionHasErrors('status');
    $this->patch(route('admin.orders.batch'), ['ids' => [], 'status' => 'confirmed'])->assertSessionHasErrors('ids');
    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

test('customers on Telegram hear about each order moved in bulk', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withoutDefer();
    $customer = User::factory()->create();
    $customer->forceFill(['telegram_user_id' => '777'])->save();
    $orders = [orderFor($customer), orderFor($customer)];

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.orders.batch'), ['ids' => array_column($orders, 'id'), 'status' => 'confirmed']);

    Http::assertSentCount(2);
});

test('the picking list adds up each product over the orders', function () {
    $first = orderFor(User::factory()->create());
    $second = orderFor(User::factory()->create());
    $second->items()->sole()->update(['product_name' => 'Toner']);
    $second->items()->create(['product_variant_id' => $first->items()->sole()->product_variant_id, 'product_name' => 'Sample', 'variant_name' => 'Standard', 'price' => 500, 'quantity' => 1]);
    $second->items()->create(['product_variant_id' => null, 'product_name' => 'Old mask', 'variant_name' => 'Small', 'price' => 300, 'quantity' => 4]);
    $cancelled = orderFor(User::factory()->create());
    $cancelled->update(['status' => OrderStatus::Cancelled]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.picking', ['ids' => [$first->id, $second->id, $cancelled->id]]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/picking')
            ->where('orders', [$first->id, $second->id])
            ->where('cancelled', [$cancelled->id])
            ->has('rows', 3)
            ->where('rows.0.product_name', 'Old mask')
            ->where('rows.0.quantity', 4)
            ->where('rows.1.product_name', 'Sample')
            ->where('rows.1.quantity', 3)
            ->where('rows.1.orders', [['id' => $first->id, 'quantity' => 2], ['id' => $second->id, 'quantity' => 1]])
            ->where('rows.2.product_name', 'Toner'));
});

test('the packing slips of several orders print together', function () {
    $cash = orderFor(User::factory()->create());
    $paid = orderFor(User::factory()->create());
    $paid->payment()->create(Payment::newAttempt() + ['qr' => 'KHQR', 'paid_at' => now()]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.slips', ['ids' => [$paid->id, $cash->id]]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/slips')
            ->has('slips', 2)
            ->where('slips.0.order.id', $cash->id)
            ->where('slips.0.cash', true)
            ->where('slips.1.cash', false)
            ->where('slips.1.order.items.0.quantity', 2));
});
