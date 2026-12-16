<?php

use App\Enums\Province;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function variant(int $price = 500, int $stock = 5): ProductVariant
{
    return ProductVariant::factory()->create(['price' => $price, 'stock' => $stock]);
}

/** Submit the checkout form for a customer with this cart. */
function checkout(array $cart, array $fields, ?User $user = null)
{
    return test()->actingAs($user ?? User::factory()->create())
        ->withSession(['cart' => $cart])
        ->post(route('checkout.store'), $fields + [
            'name' => 'Dara',
            'phone' => '012 345 678',
            'address' => '12 Street 100',
            'city' => 'Phnom Penh',
            'terms' => '1',
        ]);
}

test('a guest can add items, and adding again increases the quantity', function () {
    $variant = variant(price: 500);

    $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasNoErrors();
    $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2])->assertSessionHasNoErrors();

    $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page
        ->component('shop/cart')
        ->where('lines.0.quantity', 3)
        ->where('subtotal', 1500)
        ->where('deliveryFee', Order::DELIVERY_FEE)
        ->where('cartCount', 3));
});

test('the message after adding an item links to the cart', function () {
    $this->from(route('products.index'))->followingRedirects()
        ->post(route('cart.store'), ['variant_id' => variant()->id, 'quantity' => 1])
        ->assertInertia(fn (Assert $page) => $page
            ->hasFlash('toast.action', ['label' => 'View cart', 'url' => '/cart']));
});

test('the cart refuses more than the stock and bad quantities', function () {
    $variant = variant(stock: 2);

    foreach ([3, 0, -1, 'abc'] as $quantity) {
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => $quantity])
            ->assertSessionHasErrors('quantity');
    }

    $variant->product->update(['is_active' => false]);
    $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1])
        ->assertSessionHasErrors('quantity');
});

test('cart quantities can be changed and items removed', function () {
    $variant = variant();
    $this->withSession(['cart' => [$variant->id => 1]]);

    $this->patch(route('cart.update', $variant), ['quantity' => 4])->assertSessionHas('cart', [$variant->id => 4]);
    $this->delete(route('cart.destroy', $variant))->assertSessionHas('cart', []);
});

test('items that are no longer sold disappear from the cart', function () {
    $variant = variant();
    $variant->product->update(['is_active' => false]);

    $this->withSession(['cart' => [$variant->id => 1, 999 => 2]])
        ->get(route('cart.index'))
        ->assertInertia(fn (Assert $page) => $page->has('lines', 0)->where('cartCount', 0));
});

test('guests log in before checkout and keep their cart', function () {
    // Phone login returning to checkout is tested in PhoneLoginTest.
    $user = User::factory()->admin()->create();
    $variant = variant();
    $this->withSession(['cart' => [$variant->id => 2]]);

    $this->get(route('checkout.create'))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHas('cart', [$variant->id => 2]);
});

test('placing an order saves it, lowers the stock and empties the cart', function () {
    $user = User::factory()->create();
    $first = variant(price: 500, stock: 5);
    $second = variant(price: 250, stock: 3);

    $response = checkout([$second->id => 1, $first->id => 2], ['total' => 1400], $user);

    $order = Order::sole();
    $response->assertRedirect(route('orders.show', $order))->assertSessionMissing('cart');
    expect($order->total)->toBe(1400)
        ->and($order->delivery_fee)->toBe(150)
        ->and($order->user_id)->toBe($user->id)
        ->and($order->items)->toHaveCount(2)
        ->and($first->refresh()->stock)->toBe(3)
        ->and($second->refresh()->stock)->toBe(2);
});

test('one missing item cancels the whole order', function () {
    $available = variant(price: 500, stock: 5);
    $short = variant(price: 500, stock: 1);

    checkout([$available->id => 1, $short->id => 2], ['total' => 1650])->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(0)
        ->and($available->refresh()->stock)->toBe(5)
        ->and($short->refresh()->stock)->toBe(1);
});

test('only one customer can buy the last item', function () {
    $variant = variant(price: 500, stock: 1);

    checkout([$variant->id => 1], ['total' => 650])->assertSessionHasNoErrors();
    checkout([$variant->id => 1], ['total' => 650])->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(1)->and($variant->refresh()->stock)->toBe(0);
});

test('the customer must see the new total when a price changes', function () {
    $variant = variant(price: 900, stock: 5);

    checkout([$variant->id => 1], ['total' => 650])->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(0)->and($variant->refresh()->stock)->toBe(5);
});

test('checkout needs delivery details and a cart', function () {
    checkout([variant()->id => 1], ['total' => 650, 'name' => '', 'phone' => 'abc', 'city' => 'Paris', 'terms' => ''])
        ->assertSessionHasErrors(['name', 'phone', 'city', 'terms']);
    checkout([], ['total' => 0])->assertSessionHasErrors('cart');

    $this->withSession(['cart' => []])->get(route('checkout.create'))->assertRedirect(route('cart.index'));
});

test('the first order names a phone customer and the next checkout is filled in', function () {
    $user = User::factory()->create(['phone' => '+85512345678', 'name' => '+85512345678']);
    $variant = variant();
    $open = fn () => $this->actingAs($user)->withSession(['cart' => [$variant->id => 1]])->get(route('checkout.create'));

    orderFor(User::factory()->create());
    $open()->assertInertia(fn (Assert $page) => $page->where('lastDelivery', null));

    checkout([$variant->id => 1], ['total' => 650, 'name' => 'Sokha', 'contact_telegram' => '1'], $user)->assertSessionHasNoErrors();
    expect($user->refresh()->name)->toBe('Sokha');

    $open()->assertInertia(fn (Assert $page) => $page->where('lastDelivery', [
        'name' => 'Sokha', 'phone' => '012 345 678', 'address' => '12 Street 100', 'city' => 'Phnom Penh', 'contact_telegram' => true,
    ]));

    // Ordering for someone else does not rename the account.
    checkout([$variant->id => 1], ['total' => 650, 'name' => 'Dara'], $user);
    expect($user->refresh()->name)->toBe('Sokha');
});

test('old orders keep their price and are private', function () {
    $user = User::factory()->create();
    $variant = variant(price: 500);
    checkout([$variant->id => 1], ['total' => 650], $user);
    $variant->update(['price' => 9900]);
    $order = Order::sole();

    $this->actingAs($user)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->component('shop/order')
        ->where('order.items.0.price', 500));
    $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertNotFound();
});

test('checkout shows the delivery fee and the dates in Cambodia', function () {
    // Already 16 December in Phnom Penh.
    $this->travelTo('2026-12-15 18:00:00');

    $this->actingAs(User::factory()->create())->withSession(['cart' => [variant(price: 704)->id => 1]])
        ->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page
        ->where('subtotal', 704)
        ->where('deliveryFee', 150)
        ->where('shipping', ['from' => '17/12/2026', 'to' => '19/12/2026'])
        ->has('provinces', 25));
});

test('every province has a Khmer name', function () {
    $khmer = json_decode(file_get_contents(lang_path('km.json')), true);

    expect($khmer)->toHaveKeys(array_column(Province::cases(), 'value'));
});

test('anyone can read the terms and the privacy policy', function () {
    $this->get(route('terms'))->assertOk();
    $this->get(route('privacy'))->assertOk();
});
