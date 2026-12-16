<?php

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;

/** @param array<int, int> $quantities [variant id => quantity] */
function oldOrder(User $user, array $quantities): Order
{
    $order = Order::create([
        'user_id' => $user->id, 'status' => 'delivered', 'total' => 1000, 'name' => 'Dara',
        'phone' => '012 345 678', 'address' => '12 Street 100', 'city' => 'Phnom Penh',
    ]);

    foreach ($quantities as $id => $quantity) {
        $order->items()->create([
            'product_variant_id' => $id, 'product_name' => "Product {$id}", 'variant_name' => '50 ml',
            'price' => 500, 'quantity' => $quantity,
        ]);
    }

    return $order;
}

test('ordering again fills the cart, also after a double click', function () {
    $user = User::factory()->create();
    [$first, $second, $other] = ProductVariant::factory()->count(3)->create(['stock' => 5]);
    $order = oldOrder($user, [$first->id => 2, $second->id => 1]);
    $user->forceFill(['cart' => [$second->id => 4, $other->id => 1]])->save();

    foreach (range(1, 2) as $click) {
        $this->actingAs($user)->post(route('orders.again', $order))->assertRedirect(route('cart.index'));
        expect($user->fresh()->cart)->toEqual([$first->id => 2, $second->id => 4, $other->id => 1]);
    }
});

test('ordering again takes what is left and names the rest', function () {
    $user = User::factory()->create();
    $low = ProductVariant::factory()->create(['stock' => 1]);
    $soldOut = ProductVariant::factory()->create(['stock' => 0]);
    $inactive = ProductVariant::factory()->create(['stock' => 5]);
    $inactive->product->update(['is_active' => false]);
    $deleted = ProductVariant::factory()->create(['stock' => 5]);
    $order = oldOrder($user, [$low->id => 3, $soldOut->id => 1, $inactive->id => 1, $deleted->id => 1]);
    $order->items()->where('product_variant_id', $deleted->id)->update(['product_variant_id' => null]);

    $names = implode(', ', array_map(fn ($variant) => "Product {$variant->id} (50 ml)", [$low, $soldOut, $inactive, $deleted]));

    $this->actingAs($user)->post(route('orders.again', $order))
        ->assertRedirect(route('cart.index'))
        ->assertInertiaFlash('toast.message', "We do not have enough of: {$names}. The rest is in your cart.");
    expect($user->fresh()->cart)->toEqual([$low->id => 1]);
});

test('when nothing is available the cart stays the same', function () {
    $user = User::factory()->create();
    $order = oldOrder($user, [ProductVariant::factory()->create(['stock' => 0])->id => 1]);

    $this->actingAs($user)->from(route('orders.index'))->post(route('orders.again', $order))
        ->assertRedirect(route('orders.index'))
        ->assertInertiaFlash('toast.type', 'error');
    expect($user->fresh()->cart)->toBeNull();
});

test('customers cannot order again from an order of someone else', function () {
    $order = oldOrder(User::factory()->create(), []);

    $this->post(route('orders.again', $order))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post(route('orders.again', $order))->assertNotFound();
});
