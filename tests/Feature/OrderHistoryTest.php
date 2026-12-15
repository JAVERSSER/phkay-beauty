<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('customers see only their own orders, newest first', function () {
    $user = User::factory()->create();
    $old = orderFor($user);
    $new = orderFor($user);
    orderFor(User::factory()->create());

    $this->actingAs($user)->get(route('orders.index'))->assertInertia(fn (Assert $page) => $page
        ->component('shop/orders')
        ->has('orders.data', 2)
        ->where('orders.data.0.id', $new->id)
        ->where('orders.data.0.items', 2)
        ->where('orders.data.1.id', $old->id));
});

test('guests cannot open the order history', function () {
    $this->get(route('orders.index'))->assertRedirect(route('login'));
});
