<?php

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('each status change is added to the timeline the customer sees', function () {
    $order = orderFor($customer = User::factory()->create());
    $this->actingAs(User::factory()->admin()->create());

    foreach (['confirmed', 'packing', 'shipped'] as $status) {
        $this->patch(route('admin.orders.update', $order), ['status' => $status])->assertSessionHasNoErrors();
    }

    $this->actingAs($customer)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->has('timeline', 3)
        ->where('timeline.0.status', 'confirmed')
        ->where('timeline.2.status', 'shipped'));
});

test('admins tell the customer where a shipped parcel has arrived', function () {
    $order = orderFor($customer = User::factory()->create());
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('admin.orders.locations.store', $order), ['location' => 'Arrived at the Siem Reap branch'])
        ->assertSessionHasErrors('location');

    $order->update(['status' => OrderStatus::Shipped]);
    $this->post(route('admin.orders.locations.store', $order), ['location' => ''])->assertSessionHasErrors('location');
    $this->post(route('admin.orders.locations.store', $order), ['location' => 'Arrived at the Siem Reap branch'])
        ->assertSessionHasNoErrors();

    $this->actingAs($customer)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->has('timeline', 1)
        ->where('timeline.0.location', 'Arrived at the Siem Reap branch'));
});

test('admins can remove a location update but not a status change', function () {
    $order = orderFor(User::factory()->create());
    $order->update(['status' => OrderStatus::Shipped]);
    $location = $order->updates()->create(['location' => 'Arrived at the wrong branch']);
    $status = $order->updates()->create(['status' => OrderStatus::Shipped]);
    $other = orderFor(User::factory()->create());
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('admin.orders.locations.destroy', [$other, $location]))->assertNotFound();
    $this->delete(route('admin.orders.locations.destroy', [$order, $status]))->assertNotFound();
    $this->delete(route('admin.orders.locations.destroy', [$order, $location]))->assertRedirect();

    expect($order->updates()->pluck('id')->all())->toBe([$status->id]);
});

test('only admins can update the timeline or print a packing slip', function () {
    $order = orderFor(User::factory()->create());
    $this->actingAs(User::factory()->create(), 'admin');

    $this->post(route('admin.orders.locations.store', $order), ['location' => 'Somewhere'])->assertForbidden();
    $this->get(route('admin.orders.slip', $order))->assertForbidden();
});

test('the packing slip lists the items and the cash to collect', function () {
    $order = orderFor(User::factory()->create());

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.slip', $order))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/slip')
            ->where('cash', true)
            ->where('order.items.0.quantity', 2));
});

test('a customer on Telegram gets a message when the parcel arrives somewhere', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withoutDefer();
    $customer = User::factory()->create(['locale' => 'km']);
    $customer->forceFill(['telegram_user_id' => '777'])->save();
    $order = orderFor($customer);
    $order->update(['status' => OrderStatus::Shipped]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('telegramMessages', true));
    $this->post(route('admin.orders.locations.store', $order), ['location' => 'Arrived at the Siem Reap branch'])
        ->assertSessionHasNoErrors();

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://api.telegram.org/botbot-token/sendMessage'
        && $request['chat_id'] === '777'
        && str_contains($request['text'], "ព័ត៌មានថ្មីអំពីការបញ្ជាទិញ #{$order->id}")
        && str_contains($request['text'], 'Arrived at the Siem Reap branch')
        && str_contains($request['text'], route('orders.show', $order)));
});

test('nothing is sent to customers without Telegram, and a refused message does not fail', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Forbidden: bot was blocked by the user'], 403)]);
    $this->withoutDefer();
    $order = orderFor(User::factory()->create());
    $order->update(['status' => OrderStatus::Shipped]);
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('admin.orders.locations.store', $order), ['location' => 'Out for delivery'])->assertSessionHasNoErrors();
    Http::assertNothingSent();

    $order->user->forceFill(['telegram_user_id' => '777'])->save();
    $this->post(route('admin.orders.locations.store', $order->refresh()), ['location' => 'Out for delivery'])->assertSessionHasNoErrors();
    Http::assertSentCount(1);
    expect($order->updates()->count())->toBe(2);
});

test('a customer on Telegram gets a message when the order is delivered', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withoutDefer();
    $customer = User::factory()->create();
    $customer->forceFill(['telegram_user_id' => '777'])->save();
    $order = orderFor($customer);
    $order->update(['status' => OrderStatus::Shipped]);
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.orders.update', $order), ['status' => 'delivered'])->assertSessionHasNoErrors();
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['chat_id'] === '777'
        && str_contains($request['text'], "Your order #{$order->id}")
        && str_contains($request['text'], 'was delivered')
        && str_contains($request['text'], route('orders.show', $order)));

    // A refused change sends nothing more.
    $this->patch(route('admin.orders.update', $order), ['status' => 'delivered'])->assertSessionHasErrors('status');
    Http::assertSentCount(1);
});

test('a customer on Telegram gets a message with the tracking number when the order is shipped', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withoutDefer();
    $customer = User::factory()->create();
    $customer->forceFill(['telegram_user_id' => '777'])->save();
    $order = orderFor($customer);
    $order->update(['status' => OrderStatus::Packing]);
    $this->actingAs(User::factory()->admin()->create());

    // Earlier steps send nothing.
    $this->patch(route('admin.orders.tracking', $order), ['delivery_company' => 'J&T Express', 'tracking_number' => 'JT123456'])
        ->assertSessionHasNoErrors();
    Http::assertNothingSent();

    $this->patch(route('admin.orders.update', $order), ['status' => 'shipped'])->assertSessionHasNoErrors();
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['chat_id'] === '777'
        && str_contains($request['text'], "Your order #{$order->id}")
        && str_contains($request['text'], 'is on its way')
        && str_contains($request['text'], 'Delivery company: J&T Express')
        && str_contains($request['text'], 'Tracking number: JT123456'));
});

test('the shipped message leaves out tracking details the admin has not entered', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withoutDefer();
    $customer = User::factory()->create();
    $customer->forceFill(['telegram_user_id' => '777'])->save();
    $order = orderFor($customer);
    $order->update(['status' => OrderStatus::Packing]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.orders.update', $order), ['status' => 'shipped'])->assertSessionHasNoErrors();

    Http::assertSent(fn ($request) => str_contains($request['text'], 'is on its way')
        && ! str_contains($request['text'], 'Tracking number')
        && ! str_contains($request['text'], 'Delivery company'));
});

test('a customer on Telegram gets a message when the order is confirmed', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withoutDefer();
    $customer = User::factory()->create();
    $customer->forceFill(['telegram_user_id' => '777'])->save();
    $order = orderFor($customer);
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.orders.update', $order), ['status' => 'confirmed'])->assertSessionHasNoErrors();
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['chat_id'] === '777'
        && str_contains($request['text'], "Your order #{$order->id}")
        && str_contains($request['text'], 'is confirmed')
        && str_contains($request['text'], 'You pay $10.00 in cash when it arrives.'));

    // Starting to pack sends nothing.
    $this->patch(route('admin.orders.update', $order), ['status' => 'packing'])->assertSessionHasNoErrors();
    Http::assertSentCount(1);
});

test('a customer on Telegram gets a message when the shop cancels the order, but not when they cancel it themselves', function () {
    config(['services.telegram_bot.token' => 'bot-token']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withoutDefer();
    $customer = User::factory()->create();
    $customer->forceFill(['telegram_user_id' => '777'])->save();

    $own = orderFor($customer);
    $this->actingAs($customer)->post(route('orders.cancel', $own))->assertSessionHasNoErrors();
    Http::assertNothingSent();

    $order = orderFor($customer);
    $order->update(['status' => OrderStatus::Packing]);
    $this->actingAs(User::factory()->admin()->create());
    $this->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasNoErrors();

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['chat_id'] === '777'
        && str_contains($request['text'], "your order #{$order->id}")
        && str_contains($request['text'], 'was cancelled')
        && ! str_contains($request['text'], 'give the money back'));
});
