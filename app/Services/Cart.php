<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;

/**
 * The cart is kept as [variant id => quantity]. Customers who are logged in have
 * it in their account, so it is the same on every device. Guests have it in the
 * session, with a copy in a cookie for when the session has ended.
 *
 * Prices are never stored here: they are always read fresh from the database.
 */
class Cart
{
    private const KEY = 'cart';

    private const COOKIE_MINUTES = 60 * 24 * 30;

    public function __construct(private Session $session) {}

    /** @return array<int, int> */
    public function quantities(): array
    {
        $guestCart = $this->guestCart();
        $user = Auth::user();

        if ($user === null) {
            return $guestCart;
        }

        // Just logged in: move the guest cart to the account. When both have
        // the same item, the quantity chosen last, as a guest, is kept.
        if ($guestCart !== []) {
            $this->put($guestCart + ($user->cart ?? []));
        }

        return $user->cart ?? [];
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
            throw ValidationException::withMessages(['quantity' => __('This item is not available right now.')]);
        }

        if ($quantity > $variant->stock) {
            throw ValidationException::withMessages(['quantity' => __('Only :count left in stock.', ['count' => $variant->stock])]);
        }

        $this->put([$variant->id => $quantity] + $this->quantities());
    }

    /**
     * Put the items of an old order in the cart, as far as there is stock.
     * Doing this twice changes nothing: it only fills up to the old quantity.
     *
     * @return array{found: bool, missing: list<string>} Whether anything could be bought again, and the products we have too few of
     */
    public function addOrder(Order $order): array
    {
        /** @var Collection<int, OrderItem> $items */
        $items = $order->items()->orderBy('id')->get();
        $variants = ProductVariant::query()
            ->whereKey($items->pluck('product_variant_id')->filter())
            ->whereRelation('product', 'is_active', true)
            ->get()
            ->keyBy('id');

        $quantities = $this->quantities();
        $found = false;
        $missing = [];

        foreach ($items as $item) {
            $variant = $variants->get($item->product_variant_id);
            $available = min($item->quantity, $variant->stock ?? 0);

            if ($available < $item->quantity) {
                $missing[] = "{$item->product_name} ({$item->variant_name})";
            }

            if ($variant !== null && $available > 0) {
                $found = true;
                $quantities[$variant->id] = max($quantities[$variant->id] ?? 0, $available);
            }
        }

        if ($found) {
            $this->put($quantities);
        }

        return ['found' => $found, 'missing' => $missing];
    }

    public function remove(int $variantId): void
    {
        $this->put(array_diff_key($this->quantities(), [$variantId => true]));
    }

    public function clear(): void
    {
        $this->put([]);
    }

    /** @param array<int, int> $quantities */
    private function put(array $quantities): void
    {
        $user = Auth::user();

        if ($user === null) {
            $this->session->put(self::KEY, $quantities);
            Cookie::queue(self::KEY, (string) json_encode($quantities), self::COOKIE_MINUTES);

            return;
        }

        $user->forceFill(['cart' => $quantities])->save();
        $this->forgetGuestCart();
    }

    /** @return array<int, int> */
    private function guestCart(): array
    {
        if ($this->session->has(self::KEY)) {
            return $this->session->get(self::KEY);
        }

        $cookie = request()->cookie(self::KEY);
        $saved = is_string($cookie) ? json_decode($cookie, true) : null;

        return is_array($saved) ? $saved : [];
    }

    private function forgetGuestCart(): void
    {
        $this->session->forget(self::KEY);

        if (request()->cookies->has(self::KEY)) {
            // Also from this request, so it is not moved to the account twice.
            request()->cookies->remove(self::KEY);
            Cookie::expire(self::KEY);
        }
    }

    /**
     * Cart rows ready to display. Items the shop no longer sells are dropped.
     *
     * @return list<array{variant_id: int, quantity: int, stock: int, price: int, variant_name: string, color: string, product_name: string, slug: string, artwork: string, photos: list<string>}>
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
                'photos' => $variant->product->photos(),
            ];
        }

        $this->put(array_column($lines, 'quantity', 'variant_id'));

        return $lines;
    }

    /** @param list<array{price: int, quantity: int, ...}> $lines */
    public static function total(array $lines): int
    {
        return array_sum(array_map(fn (array $line): int => $line['price'] * $line['quantity'], $lines));
    }
}
