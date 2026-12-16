<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->variant = ProductVariant::factory()->create(['stock' => 5, 'sku' => 'P']);
    $this->product = $this->variant->product;
    $this->actingAs(User::factory()->admin()->create());
    // The browser sends files as a POST that stands for a PUT.
    $this->savePhotos = fn (array $photos, array $option = []) => $this->post(route('admin.products.update', $this->product), [
        '_method' => 'put',
        ...$this->product->only(['category_id', 'name', 'description', 'artwork', 'color']),
        'is_active' => '1',
        'variants' => [$option + ['id' => $this->variant->id, 'name' => 'A', 'sku' => 'P', 'price' => '5', 'stock' => 5, 'seen_stock' => 5]],
        ...$photos,
    ]);
});

test('customers get both photos, the main one first', function () {
    ($this->savePhotos)(['photo' => UploadedFile::fake()->image('a.jpg'), 'hover_photo' => UploadedFile::fake()->image('b.png')])
        ->assertSessionHasNoErrors();

    $product = $this->product->refresh();
    Storage::disk('public')->assertExists([$product->photo, $product->hover_photo]);
    $photos = ["/storage/{$product->photo}", "/storage/{$product->hover_photo}"];

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('newest.0.photos', $photos));
    $this->get(route('products.show', $product))->assertInertia(fn (Assert $page) => $page->where('product.photos', $photos));
    $this->patch(route('cart.update', $this->variant), ['quantity' => 1]);
    $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->where('lines.0.photos', $photos));
});

test('a product without photos has an empty list', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('newest.0.photos', []));
});

test('photos are kept, replaced and removed, and old files are deleted', function () {
    ($this->savePhotos)(['photo' => UploadedFile::fake()->image('a.jpg'), 'hover_photo' => UploadedFile::fake()->image('b.jpg')]);
    ['photo' => $first, 'hover_photo' => $second] = $this->product->refresh()->only(['photo', 'hover_photo']);

    ($this->savePhotos)([])->assertSessionHasNoErrors();
    expect($this->product->refresh()->photo)->toBe($first);

    ($this->savePhotos)(['photo' => $first, 'hover_photo' => UploadedFile::fake()->image('c.jpg')])->assertSessionHasNoErrors();
    $third = $this->product->refresh()->hover_photo;
    Storage::disk('public')->assertExists([$first, $third])->assertMissing($second);

    // Without the main photo, the second one takes its place.
    ($this->savePhotos)(['photo' => '', 'hover_photo' => $third])->assertSessionHasNoErrors();
    expect($this->product->refresh()->only(['photo', 'hover_photo']))->toBe(['photo' => $third, 'hover_photo' => null]);
    Storage::disk('public')->assertExists($third)->assertMissing($first);
});

test('only real pictures and its own photos are accepted', function () {
    ($this->savePhotos)(['photo' => UploadedFile::fake()->create('a.php', 5), 'hover_photo' => UploadedFile::fake()->image('b.jpg')->size(3000)])
        ->assertSessionHasErrors(['photo', 'hover_photo']);
    ($this->savePhotos)(['photo' => 'products/of-another-product.jpg'])->assertSessionHasErrors('photo');
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

test('a product that cannot be saved leaves no files behind', function () {
    ProductVariant::whereKey($this->variant->id)->update(['stock' => 1]);

    ($this->savePhotos)(['photo' => UploadedFile::fake()->image('a.jpg')], ['stock' => 0])->assertSessionHasErrors('variants.0.stock');
    expect(Storage::disk('public')->allFiles())->toBe([])
        ->and(Product::sole()->photo)->toBeNull();
});

test('photos on Supabase are shown from its address', function () {
    config(['filesystems.photos_url' => 'https://shop.supabase.co/storage/v1/object/public/photos']);
    $this->product->update(['photo' => 'products/a.jpg']);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('newest.0.photos', ['https://shop.supabase.co/storage/v1/object/public/photos/products/a.jpg']));
    $this->get(route('admin.products.edit', $this->product))->assertInertia(fn (Assert $page) => $page
        ->where('photosUrl', 'https://shop.supabase.co/storage/v1/object/public/photos'));
});
