<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    /**
     * Turn a cart into an order without ever selling more than we have.
     *
     * Everything runs in one transaction: either the order is saved AND the
     * stock goes down, or nothing changes at all.
     *
     * @param  array<int, int>  $quantities  [variant id => quantity]
     * @param  array{name: string, phone: string, address: string, city: string, note?: string|null}  $delivery
     * @param  int  $expectedTotal  The total in cents that the customer saw
     */
    public function handle(User $user, array $quantities, array $delivery, int $expectedTotal): Order
    {
        if ($quantities === []) {
            $this->fail('Your cart is empty.');
        }

        return DB::transaction(function () use ($user, $quantities, $delivery, $expectedTotal): Order {
            // Lock the rows, so a second buyer waits here until we finish.
            // Always locking in id order prevents deadlocks between buyers.
            $variants = ProductVariant::query()
                ->with('product')
                ->whereKey(array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($variants->count() !== count($quantities)) {
                $this->fail('An item in your cart is no longer sold. Please review your cart.');
            }

            $total = 0;
            $items = [];

            foreach ($variants as $variant) {
                $quantity = $quantities[$variant->id];
                $product = $variant->product;

                if ($product === null || ! $product->is_active) {
                    $this->fail('An item in your cart is no longer sold. Please review your cart.');
                }

                // The stock check and the update are one SQL statement, so this
                // stays correct even on a database without row locks.
                $updated = ProductVariant::query()
                    ->whereKey($variant->id)
                    ->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity);

                if ($updated !== 1) {
                    $this->fail("Sorry, there is not enough {$product->name} ({$variant->name}) left.");
                }

                $total += $variant->price * $quantity;
                $items[] = [
                    'product_variant_id' => $variant->id,
                    'product_name' => $product->name,
                    'variant_name' => $variant->name,
                    'price' => $variant->price,
                    'quantity' => $quantity,
                ];
            }

            if ($total !== $expectedTotal) {
                $this->fail('A price changed while you were shopping. Please check the new total.');
            }

            $order = Order::create([...$delivery, 'user_id' => $user->id, 'total' => $total]);
            $order->items()->createMany($items);

            return $order;
        }, attempts: 3);
    }

    /** Stops the checkout. Inside a transaction this also undoes every change. */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['cart' => $message]);
    }
}
