<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

/** Finds the street address for a point on the map. */
class Geocoder
{
    /** @return array{address: string, city: string}|null Null when no address could be found. */
    public function locate(float $latitude, float $longitude): ?array
    {
        // Four decimals is about 11 metres, close enough for a street address.
        $point = sprintf('%.4F,%.4F', $latitude, $longitude);
        $locale = app()->getLocale();
        $key = "geocode:{$locale}:{$point}";

        /** @var array{address: string, city: string}|null $known */
        $known = Cache::get($key);

        if ($known !== null) {
            return $known;
        }

        // The free map server allows one request per second for the whole shop.
        if (RateLimiter::hit('geocoder', 1) > 1) {
            return null;
        }

        [$lat, $lon] = explode(',', $point);

        try {
            $response = Http::withUserAgent(config('services.geocoder.user_agent'))
                ->timeout(5)
                ->get(config('services.geocoder.url'), [
                    'format' => 'jsonv2', 'lat' => $lat, 'lon' => $lon, 'zoom' => 18, 'accept-language' => $locale,
                ]);
        } catch (ConnectionException) {
            return null;
        }

        $parts = $response->successful() ? $response->json('address') : null;

        if (! is_array($parts)) {
            return null;
        }

        $city = $parts['state'] ?? $parts['city'] ?? '';
        $street = trim(($parts['house_number'] ?? '').' '.($parts['road'] ?? ''));
        $areas = [$street, $parts['village'] ?? '', $parts['suburb'] ?? '', $parts['town'] ?? '', $parts['city'] ?? ''];

        $found = [
            'address' => implode(', ', array_diff(array_unique(array_filter($areas)), [$city])),
            'city' => $city,
        ];

        Cache::put($key, $found, now()->addDay());

        return $found;
    }
}
