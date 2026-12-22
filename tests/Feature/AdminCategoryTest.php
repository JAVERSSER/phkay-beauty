<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('only admins can manage categories', function () {
    $category = Category::factory()->create();
    $requests = [
        ['get', route('admin.categories.index')],
        ['post', route('admin.categories.store')],
        ['put', route('admin.categories.update', $category)],
        ['patch', route('admin.categories.move', $category)],
        ['delete', route('admin.categories.destroy', $category)],
    ];

    foreach ($requests as [$method, $url]) {
        $this->{$method}($url)->assertRedirect(route('admin.login'));
    }

    // A customer logged in to the shop is a guest in the admin, which has its own login...
    $this->actingAs(User::factory()->create());

    foreach ($requests as [$method, $url]) {
        $this->{$method}($url)->assertRedirect(route('admin.login'));
    }

    // ...and is refused even when logged in there.
    $this->actingAs(User::factory()->create(), 'admin');

    foreach ($requests as [$method, $url]) {
        $this->{$method}($url)->assertForbidden();
    }
});

test('the categories are listed in shop order with their products', function () {
    $second = Category::factory()->create(['name' => 'Masks', 'position' => 2]);
    $first = Category::factory()->create(['name' => 'Cleansers', 'position' => 1]);
    Product::factory()->count(2)->create(['category_id' => $second->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/categories/index')
            ->where('categories.0.id', $first->id)
            ->where('categories.1.name', 'Masks')
            ->where('categories.1.products_count', 2));
});

test('an admin adds a category at the end of the list', function () {
    Category::factory()->create(['position' => 4]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.categories.store'), ['name' => ' Sun Care ', 'description' => ''])
        ->assertSessionHasNoErrors();

    $category = Category::query()->where('name', 'Sun Care')->sole();
    expect($category->slug)->toBe('sun-care')
        ->and($category->description)->toBe('')
        ->and($category->position)->toBe(5);
});

test('names must be different, and Khmer names still get a slug', function () {
    Category::factory()->create(['name' => 'Masks', 'slug' => 'masks']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Masks'])->assertSessionHasErrors('name');
    $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'ម៉ាស'])->assertSessionHasNoErrors();

    expect(Category::query()->where('name', 'ម៉ាស')->value('slug'))->toBe('category');
});

test('renaming keeps the address of the category', function () {
    $category = Category::factory()->create(['name' => 'Masks', 'slug' => 'masks']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.categories.update', $category), ['name' => 'Face Masks', 'description' => 'For the weekend.'])
        ->assertSessionHasNoErrors();

    expect($category->refresh()->only(['name', 'slug', 'description']))
        ->toBe(['name' => 'Face Masks', 'slug' => 'masks', 'description' => 'For the weekend.']);
});

test('a category moves one place up or down', function () {
    // Older categories may all have position 0, so the id decides.
    [$a, $b, $c] = Category::factory()->count(3)->create(['position' => 0]);
    $admin = User::factory()->admin()->create();
    $order = fn () => Category::query()->orderBy('position')->orderBy('id')->pluck('id')->all();

    $this->actingAs($admin)->patch(route('admin.categories.move', $c), ['direction' => 'up'])->assertSessionHasNoErrors();
    expect($order())->toBe([$a->id, $c->id, $b->id]);

    $this->actingAs($admin)->patch(route('admin.categories.move', $a), ['direction' => 'down']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    // Already at the top.
    $this->actingAs($admin)->patch(route('admin.categories.move', $c), ['direction' => 'up']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->actingAs($admin)->patch(route('admin.categories.move', $c), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
});

test('only an empty category can be deleted', function () {
    $used = Product::factory()->create()->category;
    $empty = Category::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->delete(route('admin.categories.destroy', $used))->assertSessionHasErrors('category');
    $this->actingAs($admin)->delete(route('admin.categories.destroy', $empty))->assertSessionHasNoErrors();

    expect(Category::query()->pluck('id')->all())->toBe([$used->id]);
});

test('the products page can show one category', function () {
    $product = Product::factory()->create();
    Product::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.products.index', ['category' => $product->category_id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('category.id', $product->category_id)
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id));
});

test('admins find orders by number, name, phone or tracking number', function (string $search, array $found) {
    $customer = User::factory()->create();
    $dara = orderFor($customer);
    $dara->update(['phone' => '012 345 678', 'tracking_number' => 'VET-KXQZ']);
    $sophea = orderFor($customer);
    $sophea->update(['name' => 'Sophea Chan', 'phone' => '+855 97-765-4321']);

    $ids = ['dara' => $dara->id, 'sophea' => $sophea->id];

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.index', ['q' => str_replace('{sophea}', (string) $sophea->id, $search)]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('q', str_replace('{sophea}', (string) $sophea->id, $search))
            ->where('orders.data', fn ($orders) => collect($orders)->pluck('id')->sort()->values()->all() === collect($found)->map(fn ($name) => $ids[$name])->sort()->values()->all()));
})->with([
    'order number with #' => ['#{sophea}', ['sophea']],
    'order number' => ['{sophea}', ['sophea']],
    'part of a name' => ['sophea', ['sophea']],
    'phone typed without spaces' => ['012345678', ['dara']],
    'phone with +855' => ['+85597765432', ['sophea']],
    'phone with 0 instead of +855' => ['097 765 4321', ['sophea']],
    'tracking number' => ['vet-kxq', ['dara']],
    'nothing' => ['nobody', []],
]);

test('the status counts follow the search', function () {
    $customer = User::factory()->create();
    orderFor($customer);
    orderFor($customer)->update(['name' => 'Sophea']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.index', ['q' => 'sophea', 'status' => 'pending']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('counts.pending', 1)
            ->where('status', 'pending')
            ->has('orders.data', 1));

    expect(Order::count())->toBe(2);
});
