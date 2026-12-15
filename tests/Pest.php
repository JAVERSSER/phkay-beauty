<?php

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/** A pending order for two pieces of one product. */
function orderFor(User $user): Order
{
    $variant = ProductVariant::factory()->create(['price' => 500, 'stock' => 5]);
    $order = Order::create([
        'user_id' => $user->id, 'total' => 1000, 'name' => 'Dara', 'phone' => '012345678', 'address' => '12 Street 100', 'city' => 'Phnom Penh',
    ]);
    $order->items()->create([
        'product_variant_id' => $variant->id, 'product_name' => 'Sample', 'variant_name' => 'Standard', 'price' => 500, 'quantity' => 2,
    ]);

    return $order;
}
