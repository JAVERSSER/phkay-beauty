<?php

use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a guest finds their cart again after the session ended', function () {
    $variant = ProductVariant::factory()->create(['stock' => 5]);

    $cookie = $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2])->getCookie('cart');
    expect($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(29)->timestamp);

    $this->flushSession();
    $this->withCookie('cart', $cookie->getValue())->get(route('cart.index'))
        ->assertInertia(fn (Assert $page) => $page->where('lines.0.quantity', 2)->where('cartCount', 2));
});

test('a cart that a guest emptied does not come back from the cookie', function () {
    $variant = ProductVariant::factory()->create(['stock' => 5]);
    $this->withCookie('cart', json_encode([$variant->id => 2]));

    $this->delete(route('cart.destroy', $variant))->assertCookie('cart', '[]');
    $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->where('cartCount', 0));
});

test('a broken cart cookie is an empty cart', function () {
    $this->withCookie('cart', 'broken')->get(route('cart.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->has('lines', 0));
});

test('a customer finds their cart again in a new session', function () {
    $user = User::factory()->create();
    $variant = ProductVariant::factory()->create(['stock' => 5]);

    $this->actingAs($user)->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 3])
        ->assertCookieMissing('cart');
    $this->flushSession();

    $this->actingAs($user->fresh())->get(route('cart.index'))
        ->assertInertia(fn (Assert $page) => $page->where('lines.0.quantity', 3)->missing('auth.user.cart'));
});

test('logging in joins the guest cart with the saved cart', function () {
    [$saved, $both, $new] = ProductVariant::factory()->count(3)->create(['stock' => 5]);
    $gone = ProductVariant::factory()->create();
    $gone->product->update(['is_active' => false]);
    $user = User::factory()->create();
    $user->forceFill(['cart' => [$saved->id => 1, $both->id => 1]])->save();

    $this->withCookie('cart', json_encode([$both->id => 3, $new->id => 2, $gone->id => 1]))
        ->actingAs($user)->get(route('cart.index'))
        ->assertCookieExpired('cart')
        ->assertInertia(fn (Assert $page) => $page->has('lines', 3)->where('cartCount', 6));

    expect($user->fresh()->cart)->toEqual([$saved->id => 1, $both->id => 3, $new->id => 2]);
});

test('placing an order empties the saved cart', function () {
    $user = User::factory()->create();
    $variant = ProductVariant::factory()->create(['price' => 500, 'stock' => 5]);
    $user->forceFill(['cart' => [$variant->id => 1]])->save();

    $this->actingAs($user)->post(route('checkout.store'), [
        'name' => 'Dara', 'phone' => '012 345 678', 'address' => '12 Street 100',
        'city' => 'Phnom Penh', 'terms' => '1', 'total' => 650,
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->cart)->toBe([]);
});
