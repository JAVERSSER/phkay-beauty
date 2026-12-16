<?php

use App\Enums\Locale;
use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the site is in English until a customer chooses Khmer', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertSee('<html lang="en"', false)
        ->assertInertia(fn (Assert $page) => $page->component('settings/profile')->where('locale', 'en'));

    $this->put(route('language.update'), ['locale' => 'km'])->assertRedirect(route('profile.edit'));

    expect($user->refresh()->locale)->toBe(Locale::Khmer);

    $this->get(route('home'))
        ->assertSee('<html lang="km"', false)
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'km'));
});

test('customers can switch back to English', function () {
    $user = User::factory()->create(['locale' => 'km']);

    $this->actingAs($user)->put(route('language.update'), ['locale' => 'en']);

    expect($user->refresh()->locale)->toBe(Locale::English);
});

test('unknown languages are refused', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('language.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');

    expect($user->refresh()->locale)->toBe(Locale::English);
});

test('guests cannot save a language', function () {
    $this->put(route('language.update'), ['locale' => 'km'])->assertRedirect(route('login'));
});

test('error messages are in the chosen language', function () {
    $variant = ProductVariant::factory()->create(['stock' => 3]);

    $this->actingAs(User::factory()->create(['locale' => 'km']))
        ->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 5])
        ->assertSessionHasErrors(['quantity' => 'នៅសល់តែ 3 ក្នុងស្តុក។']);

    $this->patch(route('profile.update'), ['name' => '', 'email' => 'a@example.com'])
        ->assertSessionHasErrors(['name' => 'សូមបំពេញឈ្មោះ។']);
});

test('Khmer texts keep the placeholders of the English ones', function () {
    $placeholders = function (string $text): array {
        preg_match_all('/:[a-z]+/', $text, $matches);
        sort($matches[0]);

        return $matches[0];
    };

    foreach (json_decode(file_get_contents(lang_path('km.json')), true, flags: JSON_THROW_ON_ERROR) as $english => $khmer) {
        expect($placeholders($khmer))->toBe($placeholders($english), $english);
    }
});
