<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Validation\ValidationException;

/**
 * The cart lives in the visitor's session as [variant id => quantity].
 * Prices are never stored here: they are always read fresh from the database.
 */
class Cart
{
    private const KEY = 'cart';

    public function __construct(private Session $session) {}

    /** @return array<int, int> */
    public function quantities(): array
    {
        return $this->session->get(self::KEY, []);
    }

    public function count(): int
    {
        return array_sum($this->quantities());
    }

    public function add(ProductVariant $variant, int $quantity): void
    {
        $this->set($variant, ($this->quantities()[$variant->id] ?? 0) + $quantity);
    }

    public function set(ProductVariant $variant, int $quantity): void
    {
        if (! $variant->product?->is_active || $variant->stock === 0) {
            throw ValidationException::withMessages(['quantity' => 'This item is not available right now.']);
        }

        if ($quantity > $variant->stock) {
            throw ValidationException::withMessages(['quantity' => "Only {$variant->stock} left in stock."]);
        }

        $this->session->put(self::KEY, [$variant->id => $quantity] + $this->quantities());
    }

    public function remove(int $variantId): void
    {
        $this->session->put(self::KEY, array_diff_key($this->quantities(), [$variantId => true]));
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    /**
     * Cart rows ready to display. Items the shop no longer sells are dropped.
     *
     * @return list<array{variant_id: int, quantity: int, stock: int, price: int, variant_name: string, color: string, product_name: string, slug: string, artwork: string}>
     */
    public function lines(): array
    {
        $quantities = $this->quantities();

        if ($quantities === []) {
            return [];
        }

        $lines = [];
        $variants = ProductVariant::query()
            ->with('product')
            ->whereKey(array_keys($quantities))
            ->whereRelation('product', 'is_active', true)
            ->orderBy('id')
            ->get();

        foreach ($variants as $variant) {
            if ($variant->product === null) {
                continue;
            }

            $lines[] = [
                'variant_id' => $variant->id,
                'quantity' => $quantities[$variant->id],
                'stock' => $variant->stock,
                'price' => $variant->price,
                'variant_name' => $variant->name,
                'color' => $variant->color ?? $variant->product->color,
                'product_name' => $variant->product->name,
                'slug' => $variant->product->slug,
                'artwork' => $variant->product->artwork,
            ];
        }

        $this->session->put(self::KEY, array_column($lines, 'quantity', 'variant_id'));

        return $lines;
    }

    /** @param list<array{price: int, quantity: int, ...}> $lines */
    public static function total(array $lines): int
    {
        return array_sum(array_map(fn (array $line): int => $line['price'] * $line['quantity'], $lines));
    }
}
