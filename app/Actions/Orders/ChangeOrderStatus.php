<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeOrderStatus
{
    /**
     * Move an order to its next status. Cancelling puts the items back in stock.
     */
    public function handle(Order $order, OrderStatus $status): void
    {
        DB::transaction(function () use ($order, $status): void {
            // Read the order again under a lock. If two admins cancel at the
            // same time, the second one sees "cancelled" and stops here, so
            // the stock is returned only once.
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($status, $current->status->next(), true)) {
                throw ValidationException::withMessages([
                    'status' => "This order is {$current->status->value} and cannot become {$status->value}.",
                ]);
            }

            if ($status !== OrderStatus::Cancelled && $current->awaitsPayment()) {
                throw ValidationException::withMessages(['status' => 'The customer has not paid this order yet.']);
            }

            $current->update(['status' => $status]);
            $current->updates()->create(['status' => $status]);

            if ($status === OrderStatus::Cancelled) {
                foreach ($current->items()->orderBy('product_variant_id')->get() as $item) {
                    ProductVariant::query()
                        ->whereKey($item->product_variant_id)
                        ->increment('stock', $item->quantity);
                }
            }
        }, attempts: 3);
    }
}
