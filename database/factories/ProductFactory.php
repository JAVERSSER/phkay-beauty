<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = Str::title(fake()->word().' '.fake()->word());

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'description' => fake()->paragraph(),
            'artwork' => fake()->randomElement(['bottle', 'dropper', 'tube', 'jar', 'compact', 'lipstick', 'brush', 'pouch']),
            'color' => fake()->hexColor(),
            'price_from' => fake()->numberBetween(200, 4000),
            'is_active' => true,
        ];
    }
}
