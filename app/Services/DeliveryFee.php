<?php

namespace App\Services;

use App\Enums\Province;

/** What delivery costs, in cents. The rules are in config/shop.php. */
class DeliveryFee
{
    /** @param int $products How many different products, not pieces */
    public static function isFree(int $subtotal, int $products): bool
    {
        return $subtotal >= config()->integer('shop.delivery.free_from')
            || $products >= config()->integer('shop.delivery.free_products');
    }

    public static function for(Province $province, int $subtotal, int $products): int
    {
        if (self::isFree($subtotal, $products)) {
            return 0;
        }

        return config()->integer($province === Province::PhnomPenh ? 'shop.delivery.fee_phnom_penh' : 'shop.delivery.fee_province');
    }

    /**
     * The fee of every province for this cart.
     *
     * @param  list<array{price: int, quantity: int, slug: string, ...}>  $lines
     * @return array<string, int>
     */
    public static function forCart(array $lines): array
    {
        $fees = [];

        foreach (Province::cases() as $province) {
            $fees[$province->value] = self::for($province, Cart::total($lines), self::products($lines));
        }

        return $fees;
    }

    /** @param list<array{slug: string, ...}> $lines */
    public static function products(array $lines): int
    {
        return count(array_unique(array_column($lines, 'slug')));
    }
}
