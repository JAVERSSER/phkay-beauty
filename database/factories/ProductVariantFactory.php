<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => 'Standard',
            'sku' => Str::upper(Str::random(10)),
            'price' => fake()->numberBetween(200, 4000),
            'stock' => fake()->numberBetween(1, 100),
            'color' => null,
        ];
    }
}
