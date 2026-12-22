<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('an admin logged in to the admin is a guest in the shop', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.home'));
    $this->get(route('admin.orders.index'))->assertOk();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('adminArea', false)
        ->where('auth.user', null));
    $this->get(route('orders.index'))->assertRedirect(route('login'));
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

test('a customer logged in to the shop must log in again to open the admin', function () {
    $this->actingAs(User::factory()->create())->get(route('orders.index'))->assertOk();

    $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.login'))->assertOk();
});

test('an admin account logged in to the shop is a customer there and cannot open the admin', function () {
    $this->actingAs(User::factory()->admin()->create(), 'web');

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('adminArea', false));
    $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
});

test('the admin keeps its session in its own cookie, only sent to /admin', function () {
    $cookie = collect($this->get(route('admin.login'))->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    expect($cookie->getPath())->toBe('/admin')
        ->and($cookie->getName())->toEndWith('-admin');
});
