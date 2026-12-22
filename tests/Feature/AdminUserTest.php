<?php

use App\Models\Order;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Boss', 'email' => 'boss@shop.test']);
    $this->actingAs($this->admin);
});

test('admins can list, filter and search users', function () {
    $dara = User::factory()->create(['name' => 'Dara', 'email' => 'dara_1@shop.test', 'phone' => '+85512345678', 'telegram_username' => 'DaraShop']);
    User::factory()->create(['name' => 'Sok', 'email' => 'sok@shop.test']);
    orderFor($dara);

    $this->get(route('admin.users.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/users/index')->has('users.data', 3)->missing('users.data.0.password'));
    $this->get(route('admin.users.index', ['type' => 'admins']))->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 1)->where('users.data.0.id', $this->admin->id));
    $this->get(route('admin.users.index', ['type' => 'admins', 'q' => 'dara']))->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 0));

    foreach (['dARA', 'dara_1@', 'darashop', '012 345 678', '12345678'] as $q) {
        $this->get(route('admin.users.index', ['q' => $q]))->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)->where('users.data.0.id', $dara->id)->where('users.data.0.orders', 1));
    }

    $this->get(route('admin.users.index', ['q' => '%']))->assertInertia(fn (Assert $page) => $page->has('users.data', 0));
});

test('admins can add an admin, who can then log in', function () {
    $this->get(route('admin.users.create'))->assertOk();
    $this->post(route('admin.users.store'), [
        'name' => 'Helper', 'email' => 'Helper@Shop.test', 'password' => 'a-good-password', 'password_confirmation' => 'a-good-password',
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index', ['type' => 'admins']));

    $helper = User::query()->where('email', 'helper@shop.test')->sole();
    expect($helper->is_admin)->toBeTrue()->and($helper->email_verified_at)->toBeNull();

    auth()->logout();
    $this->post(route('login.store'), ['email' => 'helper@shop.test', 'password' => 'a-good-password']);
    $this->assertAuthenticatedAs($helper);
});

test('a customer cannot be turned into an admin with the same email', function () {
    $customer = User::factory()->create();

    $this->post(route('admin.users.store'), [
        'name' => 'X', 'email' => $customer->email, 'password' => 'a-good-password', 'password_confirmation' => 'different',
    ])->assertSessionHasErrors(['email', 'password']);

    expect($customer->refresh()->is_admin)->toBeFalse();
});

test('deleting a user keeps their orders', function () {
    $customer = User::factory()->create();
    $order = orderFor($customer);

    $this->delete(route('admin.users.destroy', $customer))->assertSessionHasNoErrors();

    expect(User::find($customer->id))->toBeNull()->and(Order::findOrFail($order->id)->user_id)->toBeNull();
});

test('admins cannot delete themselves', function () {
    $this->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('user');

    expect($this->admin->fresh())->not->toBeNull();
});

test('admins can block and unblock a user', function () {
    $customer = User::factory()->create();

    $this->patch(route('admin.users.block', $customer), ['blocked' => true])->assertSessionHasNoErrors();
    expect($customer->refresh()->blocked_at)->not->toBeNull();
    $this->get(route('admin.users.index', ['type' => 'blocked']))->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 1)->where('users.data.0.id', $customer->id)->where('users.data.0.blocked', true));

    $this->patch(route('admin.users.block', $customer), ['blocked' => false])->assertSessionHasNoErrors();
    expect($customer->refresh()->blocked_at)->toBeNull();
    $this->actingAs($customer)->get(route('orders.index'))->assertOk();
});

test('admins cannot block themselves', function () {
    $this->patch(route('admin.users.block', $this->admin), ['blocked' => true])->assertSessionHasErrors('user');

    expect($this->admin->refresh()->blocked_at)->toBeNull();
});

test('a blocked user is logged out on their next request', function () {
    $customer = User::factory()->create();
    $customer->forceFill(['blocked_at' => now()])->save();

    $this->actingAs($customer)->get(route('home'))
        ->assertRedirect(route('login'))->assertSessionHasErrors('login');
    $this->assertGuest();
    $this->get(route('login'))->assertOk();

    $this->actingAs($customer)->getJson(route('orders.index'))->assertForbidden();
    $this->assertGuest();
});

test('a blocked admin cannot get back in with their password', function () {
    $blocked = User::factory()->admin()->create();
    $blocked->forceFill(['blocked_at' => now()])->save();
    auth()->logout();

    $this->post(route('login.store'), ['email' => $blocked->email, 'password' => 'password']);
    $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
    $this->assertGuest('admin');
});
