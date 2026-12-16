<?php

namespace Database\Seeders;

use App\Enums\RoutineStep;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /** Where the sample skincare belongs in the routine. */
    private const ROUTINE = [
        'Night Rain Cleanser' => RoutineStep::FacialWash,
        'Rice Milk Toner' => RoutineStep::Treatment,
        'Lotus Dew Serum' => RoutineStep::Treatment,
        'Moonlit Sleep Cream' => RoutineStep::Moisturizer,
        'Noon Shield Sunscreen' => RoutineStep::Moisturizer,
        'Cloud Cover Sun Milk' => RoutineStep::Moisturizer,
    ];

    /**
     * Invented sample products. Each variant is [name, price in cents, stock, color].
     */
    public function run(): void
    {
        $minutes = 0;

        foreach ($this->catalog() as $position => [$name, $description, $products]) {
            $category = Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $description,
                'position' => $position,
            ]);

            foreach ($products as [$productName, $artwork, $color, $text, $variants]) {
                $product = new Product([
                    'category_id' => $category->id,
                    'name' => $productName,
                    'slug' => Str::slug($productName),
                    'description' => $text,
                    'artwork' => $artwork,
                    'color' => $color,
                    'price_from' => min(array_column($variants, 1)),
                    'routine_step' => self::ROUTINE[$productName] ?? null,
                ]);
                // Different times, so "newest first" has a real order.
                $product->created_at = now()->subMinutes($minutes += 37);
                $product->save();

                foreach ($variants as $i => $variant) {
                    $product->variants()->create([
                        'name' => $variant[0],
                        'sku' => sprintf('PHK-%03d-%d', $product->id, $i + 1),
                        'price' => $variant[1],
                        'stock' => $variant[2],
                        'color' => $variant[3] ?? null,
                    ]);
                }
            }
        }
    }

    /**
     * @return list<array{string, string, list<array{string, string, string, string, non-empty-list<array{0: string, 1: int, 2: int, 3?: string}>}>}>
     */
    private function catalog(): array
    {
        return [
            ['Skincare', 'Cleanse, treat and moisturise', [
                ['Night Rain Cleanser', 'bottle', '#7fb2d9', 'A low-foam gel that takes off sunscreen and city dust without leaving skin tight. Massage onto damp skin, then rinse.', [['100 ml', 650, 40], ['250 ml', 1200, 18]]],
                ['Lotus Dew Serum', 'dropper', '#e58fa8', 'A light, watery serum with lotus extract and glycerin. Use two drops on clean skin, morning and night.', [['30 ml', 1450, 25]]],
                ['Rice Milk Toner', 'bottle', '#d9c9a3', 'A milky toner that softens skin before moisturiser. Pat in with your hands; no cotton needed.', [['150 ml', 900, 32]]],
                ['Moonlit Sleep Cream', 'jar', '#8c86d1', 'A cushiony night cream for dry or air-conditioned rooms. A small scoop covers the face and neck.', [['50 g', 1600, 14]]],
                ['Green Mango Clay Mask', 'jar', '#9dbb5c', 'A creamy clay mask for oily days. Leave on for ten minutes, once or twice a week.', [['80 g', 1100, 0]]],
                ['Palm Sugar Lip Balm', 'lipstick', '#c98445', 'A buttery balm with a soft caramel scent that stays put through iced coffee.', [['Clear', 350, 80]]],
            ]],
            ['Sun care', 'Daily protection for hot days', [
                ['Noon Shield Sunscreen', 'tube', '#f2b035', 'An everyday cream sunscreen that sinks in quickly and leaves no white cast. Reapply every two hours outdoors.', [['50 ml', 1250, 60], ['100 ml', 2100, 22]]],
                ['Cloud Cover Sun Milk', 'bottle', '#8ec5d6', 'A thin, shake-before-use sun milk for face and body. Comfortable under a helmet or mask.', [['75 ml', 1350, 28]]],
                ['Pocket Sun Stick', 'lipstick', '#ef8b4a', 'A clear stick for topping up on the go. It is small enough for a trouser pocket.', [['18 g', 980, 45]]],
                ['After Glow Aloe Gel', 'tube', '#6bb58a', 'A cooling gel for skin that has had enough sun. Keep it in the fridge for extra relief.', [['120 ml', 600, 36]]],
            ]],
            ['Makeup', 'Easy color for face, eyes and lips', [
                ['Second Skin Tint', 'dropper', '#c99067', 'A sheer skin tint that evens tone and lets freckles show. Blend with fingers.', [['Pearl', 1800, 12, '#f0d3b8'], ['Honey', 1800, 20, '#d9a679'], ['Amber', 1800, 16, '#b87a4b'], ['Teak', 1800, 9, '#8a5633']]],
                ['Festival Lip Color', 'lipstick', '#c2334d', 'A satin lipstick with strong color in one pass. It feels light and does not cling to dry spots.', [['Hibiscus', 950, 30, '#c2334d'], ['Brick', 950, 24, '#9c4632'], ['Rosewood', 950, 0, '#8f4a55']]],
                ['Soft Dusk Blush', 'compact', '#e0806f', 'A fine powder blush that builds slowly, so it is hard to overdo.', [['Peach', 1050, 18, '#f0a184'], ['Guava', 1050, 21, '#e0707a']]],
                ['Four Corners Eye Palette', 'compact', '#8b5e83', 'Four shades that work together: two mattes, one satin and one sparkle.', [['Dusk', 1900, 11, '#8b5e83'], ['Harvest', 1900, 7, '#b9793f']]],
                ['Steady Hand Eyeliner', 'brush', '#343a5e', 'A felt-tip liner with a flexible point. Dries in seconds and washes off with cleanser.', [['Ink', 700, 50, '#23263f'], ['Cocoa', 700, 33, '#5b3a2b']]],
                ['Quiet Matte Powder', 'compact', '#d8b48c', 'A thin pressed powder that takes down shine while keeping some glow.', [['Light', 1150, 15, '#efd8bd'], ['Medium', 1150, 19, '#d2a679']]],
            ]],
            ['Tools', 'Brushes, pouches and travel helpers', [
                ['Cloud Tip Face Brush', 'brush', '#5f7fbf', 'A dense, rounded brush for liquid or powder. Soft synthetic fibres that dry overnight.', [['One size', 850, 27]]],
                ['Fine Line Brush Trio', 'brush', '#4f9a8f', 'Three small brushes for eyes and lips: flat, fluffy and pointed.', [['Set of 3', 1200, 16]]],
                ['Fold-Flat Makeup Pouch', 'pouch', '#d9694f', 'A wipe-clean pouch that stands open on a table and folds flat in a bag.', [['Coral', 800, 22, '#d9694f'], ['Navy', 800, 13, '#2f3a6b']]],
                ['Carry-On Bottle Set', 'bottle', '#a48bc9', 'Refillable squeeze bottles with leak-tight caps and space for labels.', [['Set of 4', 550, 48]]],
            ]],
            ['Gift sets', 'Ready to give, or keep', [
                ['First Light Starter Set', 'pouch', '#f0a860', 'Travel sizes of cleanser, toner and sunscreen in a zip pouch. A simple first routine.', [['3 pieces', 1700, 20]]],
                ['Evening Calm Set', 'pouch', '#6f74b8', 'Lotus serum and sleep cream together, at a lower price than buying them one by one.', [['2 pieces', 2650, 8]]],
                ['Weekend Away Set', 'pouch', '#58a6a0', 'Sun stick, aloe gel, lip balm and a bottle set, packed for a trip to the coast.', [['4 pieces', 2200, 3]]],
                ['Color Play Set', 'pouch', '#cf5f86', 'One lipstick, one blush and the brush trio, ready to wrap.', [['3 pieces', 2800, 0]]],
            ]],
        ];
    }
}
