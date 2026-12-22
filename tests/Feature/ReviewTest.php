<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function delivered(User $user): Product
{
    orderFor($user)->update(['status' => OrderStatus::Delivered]);

    return Product::query()->latest('id')->firstOrFail();
}

test('only customers who received the product can review it', function () {
    $product = delivered($buyer = User::factory()->create());
    $send = fn () => $this->post(route('reviews.store', $product), ['rating' => 5]);

    $send()->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create());
    $send()->assertForbidden();

    $this->actingAs($buyer);
    Order::query()->update(['status' => OrderStatus::Shipped]);
    $send()->assertForbidden();
    Order::query()->update(['status' => OrderStatus::Delivered]);
    $send()->assertSessionHasNoErrors();

    expect(Review::sole()->user_id)->toBe($buyer->id);
});

test('a second review replaces the first', function () {
    $product = delivered($user = User::factory()->create());
    $this->actingAs($user);

    $this->post(route('reviews.store', $product), ['rating' => 2, 'comment' => 'Not sure']);
    $this->post(route('reviews.store', $product), ['rating' => 4]);

    expect(Review::sole())->rating->toBe(4)->comment->toBeNull();
});

test('stars must be a number from one to five', function (mixed $rating) {
    $product = delivered($user = User::factory()->create());

    $this->actingAs($user)->post(route('reviews.store', $product), ['rating' => $rating])->assertSessionHasErrors('rating');
})->with([0, 6, 'many', null]);

test('the product page shows the average and never a full name or phone number', function () {
    $product = Product::factory()->create();
    foreach (['Dara Sok' => 5, '+85512345678' => 4] as $name => $rating) {
        Review::create(['product_id' => $product->id, 'user_id' => User::factory()->create(['name' => $name])->id, 'rating' => $rating]);
    }

    $this->get(route('products.show', $product))->assertOk()
        ->assertDontSee('Dara Sok')->assertDontSee('85512345678')
        ->assertInertia(fn (Assert $page) => $page
            ->where('rating', 4.5)->where('reviewsCount', 2)->where('canReview', false)
            ->where('reviews.0.author', null)->where('reviews.1.author', 'Dara'));
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('newest.0.rating', 4.5)->where('newest.0.reviews_count', 2));
});

test('a delivered order asks for the missing reviews', function () {
    $product = delivered($user = User::factory()->create());
    $open = fn () => $this->actingAs($user)->get(route('orders.show', Order::sole()));

    $open()->assertInertia(fn (Assert $page) => $page->where('toReview', [['name' => $product->name, 'slug' => $product->slug]]));
    Review::create(['product_id' => $product->id, 'user_id' => $user->id, 'rating' => 5]);
    $open()->assertInertia(fn (Assert $page) => $page->where('toReview', []));
});

test('admins can read and delete reviews, customers cannot', function () {
    $product = delivered($user = User::factory()->create());
    $review = Review::create(['product_id' => $product->id, 'user_id' => $user->id, 'rating' => 1, 'comment' => 'Spam']);

    $this->actingAs($user)->delete(route('admin.reviews.destroy', $review))->assertRedirect(route('admin.login'));
    $this->actingAs($user, 'admin')->delete(route('admin.reviews.destroy', $review))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('admin.reviews.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/reviews/index')->where('reviews.data.0.comment', 'Spam'));
    $this->delete(route('admin.reviews.destroy', $review));

    expect(Review::count())->toBe(0);
});

test('admins see the most ordered products with their stars, without cancelled orders', function () {
    $popular = delivered($buyer = User::factory()->create());
    orderFor(User::factory()->create())->items()->update(['product_variant_id' => $popular->variants()->value('id'), 'quantity' => 3]);
    Review::create(['product_id' => $popular->id, 'user_id' => $buyer->id, 'rating' => 2]);
    $quiet = delivered(User::factory()->create());
    $cancelled = orderFor(User::factory()->create());
    $cancelled->update(['status' => OrderStatus::Cancelled]);
    $cancelled->items()->update(['quantity' => 50]);
    $old = orderFor(User::factory()->create());
    $old->forceFill(['created_at' => now()->subDays(40)])->save();
    $old->items()->update(['quantity' => 9]);

    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('admin.reviews.index'))->assertInertia(fn (Assert $page) => $page
        ->where('period', 'all')
        ->where('topProducts.0.sold', 9)
        ->where('topProducts.1.id', $popular->id)->where('topProducts.1.sold', 5)
        ->where('topProducts.1.rating', 2)->where('topProducts.1.reviews', 1)
        ->where('topProducts.2.id', $quiet->id)->where('topProducts.2.rating', null)
        ->has('topProducts', 3));
    $this->get(route('admin.reviews.index', ['period' => '30']))->assertInertia(fn (Assert $page) => $page
        ->where('period', '30')->where('topProducts.0.id', $popular->id)->has('topProducts', 2));
    $this->get(route('admin.reviews.index', ['period' => 'nonsense']))->assertInertia(fn (Assert $page) => $page->where('period', 'all'));
});
