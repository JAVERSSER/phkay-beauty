<?php

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\ClearDemoSeeder;
use Database\Seeders\DemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('the demo seeder fills the admin top products and can be removed again', function () {
    ProductVariant::factory()->count(8)->create();
    $real = orderFor(User::factory()->create());

    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class); // Running it twice replaces the first demo.

    expect(Order::count())->toBe(21)
        ->and(User::where('email', 'like', '%@demo.test')->count())->toBe(20)
        ->and(Review::count())->toBeGreaterThan(0);

    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('admin.reviews.index'))->assertInertia(fn (Assert $page) => $page->has('topProducts.4'));

    $this->seed(ClearDemoSeeder::class);

    expect(Order::sole()->id)->toBe($real->id)->and(Review::count())->toBe(0);
});
