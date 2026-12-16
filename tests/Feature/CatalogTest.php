<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/** Names of the products on the page, in order. */
function productNames(array $query = []): array
{
    $names = [];

    test()->get(route('products.index', $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$names) {
            $page->component('shop/products');
            $names = array_column($page->toArray()['props']['products']['data'], 'name');
        });

    return $names;
}

test('home page shows categories and newest products', function () {
    Product::factory()->has(ProductVariant::factory(), 'variants')->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->component('shop/home')
        ->has('categories', 1)
        ->has('newest', 1));
});

test('products are split into pages that keep the filters', function () {
    Product::factory()->count(13)->for(Category::factory())->create();

    expect(productNames())->toHaveCount(12)
        ->and(productNames(['page' => 2]))->toHaveCount(1);

    $this->get(route('products.index', ['sort' => 'name']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 13)
            ->where('products.next_url', fn (string $url) => str_contains($url, 'sort=name')));
});

test('products can be filtered by category', function () {
    $wanted = Category::factory()->create(['slug' => 'sun-care']);
    Product::factory()->for($wanted)->create(['name' => 'Sunscreen']);
    Product::factory()->create(['name' => 'Brush']);

    expect(productNames(['category' => 'sun-care']))->toBe(['Sunscreen']);
});

test('search matches part of a name and treats wildcards as text', function () {
    Product::factory()->create(['name' => 'Lotus Serum']);
    Product::factory()->create(['name' => '100% Aloe']);

    expect(productNames(['q' => 'lotus']))->toBe(['Lotus Serum'])
        ->and(productNames(['q' => '%']))->toBe(['100% Aloe']);
});

test('products can be sorted by price', function () {
    foreach (['Middle' => 500, 'Cheap' => 100, 'Costly' => 900] as $name => $price) {
        Product::factory()->create(['name' => $name, 'price_from' => $price]);
    }

    expect(productNames(['sort' => 'price_asc']))->toBe(['Cheap', 'Middle', 'Costly'])
        ->and(productNames(['sort' => 'price_desc']))->toBe(['Costly', 'Middle', 'Cheap']);
});

test('products can be filtered by price', function () {
    foreach (['Cheap' => 999, 'Middle' => 1000, 'Costly' => 2001] as $name => $price) {
        Product::factory()->create(['name' => $name, 'price_from' => $price]);
    }

    expect(productNames(['min' => '10', 'sort' => 'price_asc']))->toBe(['Middle', 'Costly'])
        ->and(productNames(['max' => '9.99']))->toBe(['Cheap'])
        ->and(productNames(['min' => '10', 'max' => '20']))->toBe(['Middle'])
        // The wrong way round still works.
        ->and(productNames(['min' => '20', 'max' => '10']))->toBe(['Middle'])
        ->and(productNames(['min' => '-5', 'max' => 'abc']))->toHaveCount(3);
});

test('the price slider covers every active product', function () {
    Product::factory()->create(['price_from' => 350]);
    Product::factory()->create(['price_from' => 2701]);
    Product::factory()->create(['price_from' => 9900, 'is_active' => false]);

    $this->get(route('products.index', ['max' => '5']))
        ->assertInertia(fn (Assert $page) => $page->where('priceBounds', ['min' => 3, 'max' => 28]));
});

test('the catalog works without products', function () {
    $this->get(route('products.index'))
        ->assertInertia(fn (Assert $page) => $page->where('priceBounds', ['min' => 0, 'max' => 0]));
});

test('the filter panel can count products before showing them', function () {
    $category = Category::factory()->create(['slug' => 'makeup']);
    Product::factory()->for($category)->create(['price_from' => 500]);
    Product::factory()->for($category)->create(['price_from' => 1500]);
    Product::factory()->create(['price_from' => 1500]);
    Product::factory()->for($category)->create(['price_from' => 1500, 'is_active' => false]);

    $count = fn (array $query) => $this->getJson(route('products.count', $query))->assertOk()->json('count');

    expect($count([]))->toBe(3)
        ->and($count(['category' => 'makeup', 'min' => '10']))->toBe(1)
        ->and($count(['min' => '50']))->toBe(0);
});

test('live search returns matching active products', function () {
    Product::factory()->count(9)->sequence(fn ($sequence) => ['name' => "Lotus {$sequence->index}"])->create();
    Product::factory()->create(['name' => 'Brush']);
    Product::factory()->create(['name' => 'Lotus hidden', 'is_active' => false]);

    $this->getJson(route('products.search', ['q' => 'lotus', 'sort' => 'name']))
        ->assertOk()
        ->assertJsonPath('total', 9)
        ->assertJsonCount(8, 'products')
        ->assertJsonPath('products.0.name', 'Lotus 0');

    // Before anything is typed, there is something to browse.
    $this->getJson(route('products.search'))->assertOk()->assertJsonPath('total', 10);
});

test('live search can be filtered', function () {
    $category = Category::factory()->create(['slug' => 'makeup']);
    Product::factory()->for($category)->create(['name' => 'Lotus Tint', 'price_from' => 1500]);
    Product::factory()->for($category)->create(['name' => 'Lotus Balm', 'price_from' => 500]);
    Product::factory()->create(['name' => 'Lotus Serum', 'price_from' => 1500]);

    $this->getJson(route('products.search', ['q' => 'lotus', 'category' => 'makeup', 'min' => '10']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('products.0.name', 'Lotus Tint')
        ->assertJsonPath('priceBounds', ['min' => 5, 'max' => 15])
        ->assertJsonCount(2, 'categories');
});

test('sold out products can be hidden', function () {
    Product::factory()->has(ProductVariant::factory()->state(['stock' => 0]), 'variants')->create(['name' => 'Gone']);
    Product::factory()->has(ProductVariant::factory()->state(['stock' => 2]), 'variants')->create(['name' => 'Here']);

    expect(productNames())->toHaveCount(2)
        ->and(productNames(['in_stock' => 1]))->toBe(['Here']);
});

test('product cards know their options and what is in the cart', function () {
    $variant = ProductVariant::factory()->create(['name' => '30 ml', 'price' => 500, 'stock' => 4]);

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.variants', [['id' => $variant->id, 'name' => '30 ml', 'original_price' => null, 'price' => 500, 'stock' => 4]])
        ->where('cartQuantities', []));

    $this->withSession(['cart' => [$variant->id => 2]])
        ->get(route('products.index'))
        ->assertInertia(fn (Assert $page) => $page->where("cartQuantities.{$variant->id}", 2));
});

test('strange filter values do not break the page', function () {
    Product::factory()->create();

    expect(productNames(['sort' => 'password', 'q' => ['a'], 'category' => ['b']]))->toHaveCount(1);
});

test('inactive products are hidden everywhere', function () {
    $product = Product::factory()->create(['is_active' => false]);

    expect(productNames())->toBe([]);
    $this->get(route('products.show', $product))->assertNotFound();
});

test('product page shows its variants and related products', function () {
    $product = Product::factory()->has(ProductVariant::factory()->count(2), 'variants')->create();
    Product::factory()->for($product->category)->create(['name' => 'Neighbour']);
    Product::factory()->create(['name' => 'Other category']);

    $this->get(route('products.show', $product))->assertInertia(fn (Assert $page) => $page
        ->component('shop/product')
        ->where('product.name', $product->name)
        ->has('product.variants', 2)
        ->has('related', 1)
        ->where('related.0.name', 'Neighbour'));
});

test('the product price follows its cheapest variant', function () {
    $product = Product::factory()->create();
    ProductVariant::factory()->for($product)->create(['price' => 900]);
    $cheap = ProductVariant::factory()->for($product)->create(['price' => 400]);

    expect($product->refresh()->price_from)->toBe(400);

    $cheap->delete();

    expect($product->refresh()->price_from)->toBe(900);
});

test('the number of queries does not grow with the number of products', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        productNames();

        return count(DB::getQueryLog());
    };

    Product::factory()->has(ProductVariant::factory(), 'variants')->create();
    $withOne = $count();
    Product::factory()->count(10)->has(ProductVariant::factory(), 'variants')->create();

    expect($count())->toBe($withOne);
});

test('options keep the order they were added in', function () {
    $product = Product::factory()->create();
    foreach (['Pearl' => 12, 'Honey' => 20, 'Teak' => 9] as $name => $stock) {
        ProductVariant::factory()->for($product)->create(['name' => $name, 'stock' => $stock]);
    }

    $this->get(route('products.show', $product))->assertInertia(fn (Assert $page) => $page
        ->where('product.variants.0.name', 'Pearl')
        ->where('product.variants.1.name', 'Honey')
        ->where('product.variants.2.name', 'Teak'));
});
