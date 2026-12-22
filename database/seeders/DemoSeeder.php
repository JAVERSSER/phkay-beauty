<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Twenty demo customers, each with one order, and reviews on the delivered
 * ones, so the admin's top products and reviews have something to show.
 *
 * Run: php artisan db:seed --class=DemoSeeder
 * Remove: php artisan db:seed --class=ClearDemoSeeder
 *
 * Demo customers have an email ending in @demo.test. Running it again first
 * removes the earlier demo customers, their orders and reviews.
 */
class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public const DOMAIN = '@demo.test';

    private const NAMES = [
        'Sokha Chan', 'Dara Kim', 'Srey Neang', 'Visal Heng', 'Bopha Lim', 'Rithy Sok', 'Channary Ouk', 'Piseth Chea',
        'Sreymom Ly', 'Vannak Touch', 'Kanha Mao', 'Sophea Nhem', 'Rachana Pen', 'Borey Seng', 'Malis Keo', 'Chenda Phan',
        'Sovann Yim', 'Leakena Ros', 'Makara Tep', 'Sothea Kong',
    ];

    private const CITIES = ['Phnom Penh', 'Siem Reap', 'Battambang', 'Kampot', 'Sihanoukville'];

    /** Comments by star rating. */
    private const COMMENTS = [
        5 => ['Love it, my skin feels so soft!', 'Best product I have tried this year.', 'Fast delivery and works great.', 'Will buy again for sure.', null],
        4 => ['Very good, but the bottle is small.', 'Nice smell and gentle on my skin.', 'Good quality for the price.', null],
        3 => ['It is okay, I expected more.', 'Works, but takes a long time to see results.', null],
        2 => ['Made my skin a little dry.', 'Not for sensitive skin.'],
        1 => ['Broke me out, sorry.'],
    ];

    public function run(): void
    {
        $variants = ProductVariant::query()
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->with('product:id,name')
            ->orderBy('id')
            ->get();

        if ($variants->isEmpty()) {
            $this->command->error('There are no active products to order. Run the CatalogSeeder first.');

            return;
        }

        mt_srand(20); // The same demo every time.

        DB::transaction(function () use ($variants): void {
            self::clear();

            // A few favourites get most of the orders, so the ranking is clear.
            $favourites = $variants->take(5)->values();
            // The third favourite gets poor reviews, to show the low rating warning.
            $disliked = $favourites->get(2)?->product_id;
            $password = Hash::make('password');

            foreach (self::NAMES as $i => $name) {
                $user = User::query()->forceCreate([
                    'name' => $name,
                    'email' => 'demo-'.($i + 1).self::DOMAIN,
                    'password' => $password,
                    'email_verified_at' => now(),
                ]);

                $status = match (true) {
                    $i < 13 => OrderStatus::Delivered,
                    $i < 16 => OrderStatus::Shipped,
                    $i < 18 => OrderStatus::Pending,
                    default => OrderStatus::Cancelled,
                };
                $createdAt = now()->subDays(mt_rand(1, 60))->subMinutes(mt_rand(0, 1440));

                $lines = collect(range(1, mt_rand(1, 3)))
                    ->map(fn () => mt_rand(1, 100) <= 70 ? $favourites->random() : $variants->random())
                    ->unique('id');

                $deliveryFee = 150;
                $order = new Order([
                    'user_id' => $user->id,
                    'status' => $status,
                    'total' => 0,
                    'delivery_fee' => $deliveryFee,
                    'name' => $name,
                    'phone' => '0'.mt_rand(10, 99).mt_rand(100000, 999999),
                    'address' => 'Street '.mt_rand(1, 600).', No. '.mt_rand(1, 200),
                    'city' => self::CITIES[array_rand(self::CITIES)],
                    'note' => 'Demo order',
                ]);
                $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

                $total = $deliveryFee;
                foreach ($lines as $variant) {
                    $quantity = mt_rand(1, 3);
                    $total += $variant->price * $quantity;
                    $order->items()->create([
                        'product_variant_id' => $variant->id,
                        'product_name' => $variant->product->name,
                        'variant_name' => $variant->name,
                        'price' => $variant->price,
                        'quantity' => $quantity,
                    ]);

                    if ($status === OrderStatus::Delivered && mt_rand(1, 100) <= 85) {
                        $rating = $variant->product_id === $disliked ? mt_rand(1, 3) : mt_rand(4, 5);
                        $comments = self::COMMENTS[$rating];
                        $review = new Review([
                            'product_id' => $variant->product_id,
                            'user_id' => $user->id,
                            'rating' => $rating,
                            'comment' => $comments[array_rand($comments)],
                        ]);
                        $reviewedAt = $createdAt->copy()->addDays(mt_rand(3, 10))->min(now());
                        $review->forceFill(['created_at' => $reviewedAt, 'updated_at' => $reviewedAt])->save();
                    }
                }
                $order->forceFill(['total' => $total])->saveQuietly();
            }
        });

        $this->command->info('Added 20 demo customers with orders and '.Review::query()->whereHas('user', fn ($query) => $query->where('email', 'like', '%'.self::DOMAIN))->count().' reviews.');
    }

    /** Removes the demo customers, their orders and their reviews. */
    public static function clear(): void
    {
        $users = User::query()->where('email', 'like', '%'.self::DOMAIN)->pluck('id');

        Order::query()->whereIn('user_id', $users)->delete(); // Items go with them.
        User::query()->whereKey($users)->delete(); // Reviews go with them.
    }
}
