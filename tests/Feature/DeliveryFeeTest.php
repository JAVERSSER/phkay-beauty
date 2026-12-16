<?php

use App\Enums\Province;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\DeliveryFee;

function order(array $cart, int $total, string $city = 'Phnom Penh', array $fields = [])
{
    return test()->actingAs(User::factory()->create())->withSession(['cart' => $cart])->post(route('checkout.store'), $fields + [
        'name' => 'Dara', 'phone' => '012 345 678', 'address' => '12 Street 100', 'city' => $city, 'terms' => '1', 'total' => $total,
    ]);
}

test('delivery is free from ten dollars or with two different products', function (int $subtotal, int $products, int $phnomPenh, int $province) {
    expect(DeliveryFee::for(Province::PhnomPenh, $subtotal, $products))->toBe($phnomPenh)
        ->and(DeliveryFee::for(Province::SiemReap, $subtotal, $products))->toBe($province);
})->with([
    'one cheap product' => [999, 1, 150, 200],
    'exactly ten dollars' => [1000, 1, 0, 0],
    'two cheap products' => [300, 2, 0, 0],
]);

test('orders save the fee of the province', function () {
    $variant = ProductVariant::factory()->create(['price' => 500, 'stock' => 5]);

    // The total for Phnom Penh is not enough for Kampot.
    order([$variant->id => 1], 650, 'Kampot')->assertSessionHasErrors('cart');
    order([$variant->id => 1], 700, 'Kampot')->assertSessionHasNoErrors();

    expect(Order::sole()->delivery_fee)->toBe(200);
});

test('two options of one product are not two products', function () {
    $product = Product::factory()->create();
    [$small, $large] = ProductVariant::factory()->count(2)->for($product)->create(['price' => 200, 'stock' => 5]);

    order([$small->id => 1, $large->id => 1], 400)->assertSessionHasErrors('cart');
    order([$small->id => 1, $large->id => 1], 550)->assertSessionHasNoErrors();
});

test('customers can choose a known delivery company', function () {
    $variant = ProductVariant::factory()->create(['price' => 1000, 'stock' => 5]);

    order([$variant->id => 1], 1000, fields: ['delivery_company' => 'Pigeon'])->assertSessionHasErrors('delivery_company');
    order([$variant->id => 1], 1000, fields: ['delivery_company' => 'J&T Express'])->assertSessionHasNoErrors();

    expect(Order::sole()->delivery_company?->value)->toBe('J&T Express');
});
