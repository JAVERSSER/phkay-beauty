<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => Http::preventStrayRequests());

test('coordinates become an address and are looked up once', function () {
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response(['address' => [
        'house_number' => '12', 'road' => 'Street 100', 'village' => 'Sangkat Wat Phnom',
        'town' => 'Khan Daun Penh', 'state' => 'Phnom Penh',
    ]])]);
    $this->actingAs(User::factory()->create());

    foreach (range(1, 2) as $ignored) {
        $this->postJson(route('checkout.location'), ['latitude' => 11.55642, 'longitude' => 104.92821])
            ->assertExactJson(['address' => '12 Street 100, Sangkat Wat Phnom, Khan Daun Penh', 'city' => 'Phnom Penh']);
    }

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['lat'] === '11.5564' && $request['lon'] === '104.9282');
});

test('checkout still works when the map service fails', function (mixed $response) {
    Http::fake(['*' => $response]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('checkout.location'), ['latitude' => 11.5, 'longitude' => 104.9])
        ->assertExactJson(['address' => '', 'city' => '']);
})->with([
    'server error' => fn () => Http::response('', 500),
    'no address there' => fn () => Http::response(['error' => 'Unable to geocode']),
    'no connection' => fn () => Http::failedConnection(),
]);

test('the lookup needs a customer and real coordinates', function () {
    $this->postJson(route('checkout.location'), ['latitude' => 11.5, 'longitude' => 104.9])->assertUnauthorized();

    $this->actingAs(User::factory()->create())
        ->postJson(route('checkout.location'), ['latitude' => 91, 'longitude' => 'x'])
        ->assertJsonValidationErrors(['latitude', 'longitude']);
});
