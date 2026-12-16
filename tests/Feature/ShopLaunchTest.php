<?php

use App\Enums\RoutineStep;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the routine page groups visible products by step', function () {
    Product::factory()->create(['routine_step' => RoutineStep::FacialWash, 'name' => 'Foam']);
    Product::factory()->create(['routine_step' => RoutineStep::FacialWash, 'is_active' => false]);
    Product::factory()->create();

    $this->get(route('routine'))->assertInertia(fn (Assert $page) => $page
        ->component('shop/routine')->has('steps', 4)->has('steps.0.products', 0)
        ->has('steps.1.products', 1)->where('steps.1.products.0.name', 'Foam'));
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('hasRoutine', true));
});

test('the shop only calls itself official when that is turned on', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('official', false));
    config(['shop.official' => true]);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('official', true));
});

test('admins can set a routine step and a discount', function () {
    $form = fn (string $oldPrice) => [
        'category_id' => Category::factory()->create()->id, 'name' => 'Foam', 'description' => 'Soft.', 'artwork' => 'tube',
        'color' => '#7fb2d9', 'is_active' => true, 'routine_step' => 2,
        'variants' => [['id' => null, 'name' => '50 ml', 'sku' => 'F-1', 'price' => '9.00', 'original_price' => $oldPrice, 'stock' => 5]],
    ];
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('admin.products.store'), $form('8.00'))->assertSessionHasErrors('variants.0.original_price');
    $this->post(route('admin.products.store'), $form('10.00'))->assertSessionHasNoErrors();

    expect(Product::sole()->routine_step)->toBe(RoutineStep::FacialWash)
        ->and(ProductVariant::sole()->original_price)->toBe(1000)
        ->and(ProductVariant::sole()->price)->toBe(900);
});

test('admins see which options are almost sold out', function () {
    $low = ProductVariant::factory()->create(['stock' => 10, 'name' => 'Small']);
    // Plenty in total, but one option is low.
    ProductVariant::factory()->for($low->product)->create(['stock' => 500]);
    ProductVariant::factory()->create(['stock' => 11]);
    ProductVariant::factory()->for(Product::factory()->create(['is_active' => false]))->create(['stock' => 0]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.orders.index'))->assertInertia(fn (Assert $page) => $page->where('lowStock', 1));
    $this->get(route('admin.products.index', ['low' => 1]))->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)->where('products.data.0.low.0.name', 'Small')->has('products.data.0.low', 1));
});

test('customers see the tracking details that an admin saves', function () {
    $order = orderFor($user = User::factory()->create());
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('admin.orders.tracking', $order), ['delivery_company' => 'Pigeon', 'tracking_number' => ''])
        ->assertSessionHasErrors('delivery_company');
    $this->patch(route('admin.orders.tracking', $order), ['delivery_company' => 'Virak Buntham', 'tracking_number' => 'VB-123'])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->where('order.delivery_company', 'Virak Buntham')->where('order.tracking_number', 'VB-123'));
});
