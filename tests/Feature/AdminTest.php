<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;

function admin(): User
{
    return User::factory()->admin()->create();
}

/** Form data for a product with one option. */
function productForm(array $variant = [], array $product = []): array
{
    return $product + [
        'category_id' => Category::factory()->create()->id,
        'name' => 'River Mist',
        'description' => 'A light face mist.',
        'artwork' => 'bottle',
        'color' => '#7fb2d9',
        'is_active' => true,
        'variants' => [$variant + ['id' => null, 'name' => '50 ml', 'sku' => 'MIST-1', 'price' => '4.35', 'stock' => 10, 'color' => null]],
    ];
}

test('only admins can use the admin pages', function () {
    $order = orderFor(User::factory()->create());
    $product = Product::factory()->create();
    $requests = [
        ['get', route('admin.orders.index')],
        ['get', route('admin.orders.show', $order)],
        ['patch', route('admin.orders.update', $order)],
        ['patch', route('admin.orders.tracking', $order)],
        ['patch', route('admin.orders.batch')],
        ['get', route('admin.orders.slips', ['ids' => [$order->id]])],
        ['get', route('admin.orders.picking', ['ids' => [$order->id]])],
        ['get', route('admin.reviews.index')],
        ['get', route('admin.products.index')],
        ['get', route('admin.products.create')],
        ['post', route('admin.products.store')],
        ['get', route('admin.products.edit', $product)],
        ['put', route('admin.products.update', $product)],
        ['get', route('admin.users.index')],
        ['get', route('admin.users.create')],
        ['post', route('admin.users.store')],
        ['delete', route('admin.users.destroy', $order->user_id)],
        ['patch', route('admin.users.block', $order->user_id)],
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

test('after login, admins go to the admin pages and customers to their orders', function () {
    $this->post(route('login.store'), ['email' => admin()->email, 'password' => 'password'])
        ->assertRedirect(route('admin.home', absolute: false));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))->assertRedirect(route('orders.index'));
});

test('nobody can make themselves an admin by logging in or editing a profile', function () {
    Socialite::fake('google', (new ProviderUser)->setRaw(['is_admin' => true])->map(['id' => 'abc-1', 'name' => 'Sly']));
    config(['services.google.client_id' => '12345', 'services.google.client_secret' => 'secret']);
    $this->get(route('social-login.callback', ['provider' => 'google', 'code' => 'code', 'is_admin' => true]));
    $user = User::sole();
    expect($user->is_admin)->toBeFalse();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Sly', 'is_admin' => true]);
    expect($user->refresh()->is_admin)->toBeFalse();
});

test('admins can list, filter and open orders', function () {
    $order = orderFor(User::factory()->create());
    $cancelled = orderFor(User::factory()->create());
    $cancelled->update(['status' => OrderStatus::Cancelled]);
    $this->actingAs(admin());

    // The list opens on the orders still to do, so the cancelled one is under "all".
    $this->get(route('admin.orders.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/orders/index')->where('view', 'todo')->has('orders.data', 1)->where('counts.pending', 1));
    $this->get(route('admin.orders.index', ['status' => 'all']))->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 2)->where('orders.data.0.payment', 'cash'));
    $this->get(route('admin.orders.index', ['status' => 'cancelled']))->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)->where('orders.data.0.id', $cancelled->id));
    $this->get(route('admin.orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->component('admin/orders/show')->where('next', ['confirmed', 'cancelled']));
});

test('orders move forward one step at a time', function () {
    $order = orderFor(User::factory()->create());
    $this->actingAs(admin());

    $this->patch(route('admin.orders.update', $order), ['status' => 'delivered'])->assertSessionHasErrors('status');
    $this->patch(route('admin.orders.update', $order), ['status' => 'nonsense'])->assertSessionHasErrors('status');

    foreach (['confirmed', 'packing', 'shipped', 'delivered'] as $status) {
        $this->patch(route('admin.orders.update', $order), ['status' => $status])->assertSessionHasNoErrors();
    }

    $this->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
});

test('cancelling returns the stock exactly once', function () {
    $order = orderFor(User::factory()->create());
    $variant = ProductVariant::sole();
    $variant->update(['stock' => 3]);
    $this->actingAs(admin());

    $this->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasNoErrors();
    $this->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasErrors('status');

    expect($variant->refresh()->stock)->toBe(5);
});

test('admins can add a product', function () {
    $this->actingAs(admin())->post(route('admin.products.store'), productForm())->assertSessionHasNoErrors();

    $product = Product::sole();
    expect($product->slug)->toBe('river-mist')
        ->and($product->price_from)->toBe(435)
        ->and($product->variants->sole()->stock)->toBe(10);

    $this->post(route('admin.products.store'), productForm(['sku' => 'MIST-2']))->assertSessionHasNoErrors();
    $this->post(route('admin.products.store'), productForm(['sku' => 'MIST-3'], ['name' => 'ទឹក']))->assertSessionHasNoErrors();
    expect(Product::pluck('slug')->unique())->toHaveCount(3);
});

test('editing changes, adds and removes options but keeps the address', function () {
    $product = Product::factory()->create(['slug' => 'old-address']);
    $keep = ProductVariant::factory()->for($product)->create(['stock' => 5, 'sku' => 'KEEP']);
    $remove = ProductVariant::factory()->for($product)->create();
    $form = productForm(['id' => $keep->id, 'sku' => 'KEEP', 'price' => '9.99', 'stock' => 5, 'seen_stock' => 5], ['is_active' => false]);
    $form['variants'][] = ['id' => null, 'name' => 'New', 'sku' => 'NEW', 'price' => '2', 'stock' => 1];

    $this->actingAs(admin())->put(route('admin.products.update', $product), $form)->assertSessionHasNoErrors();

    $product->refresh();
    expect($product->name)->toBe('River Mist')
        ->and($product->slug)->toBe('old-address')
        ->and($product->is_active)->toBeFalse()
        ->and($product->price_from)->toBe(200)
        ->and($product->variants()->orderBy('id')->pluck('sku')->all())->toBe(['KEEP', 'NEW'])
        ->and(ProductVariant::find($remove->id))->toBeNull()
        ->and($keep->refresh()->price)->toBe(999);
});

test('editing stock does not undo sales made while the form was open', function () {
    $variant = ProductVariant::factory()->create(['stock' => 10, 'sku' => 'S']);
    $this->actingAs(admin());
    $save = fn (int $stock) => $this->put(
        route('admin.products.update', $variant->product),
        productForm(['id' => $variant->id, 'sku' => 'S', 'stock' => $stock, 'seen_stock' => 10]),
    );

    // The admin opened the form at 10, then customers bought 3.
    ProductVariant::whereKey($variant->id)->update(['stock' => 7]);

    $save(15)->assertSessionHasNoErrors();
    expect($variant->refresh()->stock)->toBe(12);

    ProductVariant::whereKey($variant->id)->update(['stock' => 4]);
    $save(0)->assertSessionHasErrors('variants.0.stock');
    expect($variant->refresh()->stock)->toBe(4);
});

test('bad product data is refused', function () {
    $other = ProductVariant::factory()->create(['sku' => 'TAKEN']);
    $product = Product::factory()->create();
    $this->actingAs(admin());

    $this->post(route('admin.products.store'), productForm(['sku' => 'TAKEN', 'price' => '-1', 'stock' => -5], ['color' => 'red', 'artwork' => 'ship']))
        ->assertSessionHasErrors(['variants.0.sku', 'variants.0.price', 'variants.0.stock', 'color', 'artwork']);
    $this->post(route('admin.products.store'), ['variants' => 'x'] + productForm())->assertSessionHasErrors('variants');
    // An option of another product cannot be taken over.
    $this->put(route('admin.products.update', $product), productForm(['id' => $other->id, 'sku' => 'X']))
        ->assertSessionHasErrors('variants.0.id');
});

test('the home page of the separate admin site is the admin', function () {
    config(['shop.admin_site' => true]);

    $this->get('/')->assertRedirect(route('admin.home'));
    $this->get('/admin')->assertRedirect(route('admin.login'));
});

test('the admin address of the live site opens the admin, and the shop address the shop', function () {
    config(['shop.admin_host' => 'admin.shop.test']);

    $this->get('https://admin.shop.test/')->assertRedirect('https://admin.shop.test/admin');
    $this->get('https://admin.shop.test/admin')->assertRedirect('https://admin.shop.test/admin/login');
    $this->get('https://shop.test/')->assertOk();
});
