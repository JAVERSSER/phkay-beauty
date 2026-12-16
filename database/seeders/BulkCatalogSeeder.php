<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

/**
 * Fills the shop with 100,000 invented products for the speed tests.
 * Run it only on the test database: see loadtest/README.md.
 */
class BulkCatalogSeeder extends Seeder
{
    private const TOTAL = 100_000;

    private const CHUNK = 1_000;

    public function run(): void
    {
        mt_srand(2026); // The same "random" data every time.

        $first = ['Lotus', 'River', 'Amber', 'Cloud', 'Mango', 'Silk', 'Pearl', 'Ginger', 'Jasmine', 'Coral', 'Moss', 'Saffron', 'Indigo', 'Honey', 'Willow', 'Ember', 'Tide', 'Maple', 'Olive', 'Plum'];
        $second = ['Morning', 'Evening', 'Gentle', 'Bright', 'Quiet', 'Velvet', 'Fresh', 'Daily', 'Soft', 'Golden', 'Cool', 'Warm', 'Pure', 'Light', 'Deep'];
        $third = ['Balm', 'Serum', 'Mist', 'Tint', 'Cream', 'Cleanser', 'Mask', 'Oil', 'Powder', 'Brush', 'Toner', 'Gel'];
        $categories = Category::query()->orderBy('id')->pluck('id')->all();
        $now = now();

        for ($start = 1; $start <= self::TOTAL; $start += self::CHUNK) {
            $products = [];

            for ($n = $start; $n < $start + self::CHUNK; $n++) {
                $name = $first[mt_rand(0, 19)].' '.$second[mt_rand(0, 14)].' '.$third[mt_rand(0, 11)];
                $products[] = [
                    'category_id' => $categories[mt_rand(0, count($categories) - 1)],
                    'name' => "{$name} {$n}",
                    'slug' => "item-{$n}",
                    'description' => "{$name} is an invented product for speed tests. It has a description of normal length, so every row is about as big as in a real shop.",
                    'artwork' => Product::ARTWORKS[mt_rand(0, 7)],
                    'color' => sprintf('#%06x', mt_rand(0x555555, 0xDDDDDD)),
                    'price_from' => mt_rand(200, 5000),
                    'is_active' => mt_rand(1, 100) > 3,
                    'created_at' => $when = $now->subMinutes(mt_rand(1, 1_000_000)),
                    'updated_at' => $when,
                ];
            }

            Product::query()->insert($products);

            $variants = [];
            $saved = Product::query()->whereIn('slug', array_column($products, 'slug'))->get(['id', 'price_from']);

            foreach ($saved as $product) {
                foreach (range(1, mt_rand(1, 3)) as $option) {
                    $variants[] = [
                        'product_id' => $product->id,
                        'name' => "Option {$option}",
                        'sku' => "BULK-{$product->id}-{$option}",
                        'price' => $product->price_from + ($option - 1) * 300,
                        'stock' => mt_rand(0, 9) === 0 ? 0 : mt_rand(1, 200),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            ProductVariant::query()->insert($variants);
        }
    }
}
