<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Telegram\CustomerMessages;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Work on several orders at once, chosen with the checkboxes in the order list. */
class OrderBatchController extends Controller
{
    /** At most a few pages of the list at a time. */
    private const MAX = 100;

    /**
     * Move each order one step forward. An order that cannot move, such as one still
     * waiting for its ABA payment, is skipped and named. Cancelling stays on the order's
     * own page, because it can involve PayWay and a refund.
     */
    public function update(Request $request, ChangeOrderStatus $changeStatus, CustomerMessages $messages): RedirectResponse
    {
        $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)->only([OrderStatus::Confirmed, OrderStatus::Packing, OrderStatus::Shipped, OrderStatus::Delivered])],
        ]);
        $status = OrderStatus::from($request->string('status')->toString());
        $orders = $this->orders($request);
        $moved = [];
        $skipped = [];

        foreach ($orders as $order) {
            try {
                $changeStatus->handle($order, $status);
            } catch (ValidationException $exception) {
                $skipped[] = "#{$order->id}: ".$exception->validator->errors()->first('status');

                continue;
            }

            $moved[] = $order->id;
            $messages->statusChanged($order, $status);
        }

        $count = count($moved);
        $done = $count === 1 ? "Order #{$moved[0]} is now {$status->value}." : "{$count} orders are now {$status->value}.";

        Inertia::flash('toast', $skipped === []
            ? ['type' => 'success', 'message' => $done]
            : ['type' => $count === 0 ? 'error' : 'warning', 'message' => ($count > 0 ? $done.' ' : '').'Not changed: '.implode(' ', $skipped)]);

        return back();
    }

    /** One packing slip per page, printed in one go. */
    public function slips(Request $request): Response
    {
        $orders = $this->orders($request)->load('items:id,order_id,product_name,variant_name,price,quantity', 'payment:id,order_id,paid_at');

        return Inertia::render('admin/orders/slips', [
            'slips' => $orders->map(fn (Order $order): array => [
                'order' => $order->only(['id', 'total', 'delivery_fee', 'name', 'phone', 'address', 'city', 'note', 'delivery_company', 'tracking_number', 'items', 'created_at']),
                'cash' => $order->payment?->paid_at === null,
            ])->values(),
        ]);
    }

    /** Everything to take from the shelves for these orders, each product once. Cancelled orders are left out. */
    public function picking(Request $request): Response
    {
        $orders = $this->orders($request);
        $included = $orders->reject(fn (Order $order): bool => $order->status === OrderStatus::Cancelled);

        $rows = OrderItem::query()
            ->whereIn('order_id', $included->modelKeys())
            ->orderBy('product_name')
            ->orderBy('variant_name')
            ->orderBy('order_id')
            ->get(['order_id', 'product_variant_id', 'product_name', 'variant_name', 'quantity'])
            ->groupBy(fn (OrderItem $item): string => $item->product_variant_id !== null ? "variant {$item->product_variant_id}" : "{$item->product_name}\n{$item->variant_name}")
            ->map(fn ($items): array => [
                'product_name' => $items->first()->product_name,
                'variant_name' => $items->first()->variant_name,
                'quantity' => $items->sum('quantity'),
                'orders' => $items->map(fn (OrderItem $item): array => ['id' => $item->order_id, 'quantity' => $item->quantity])->values(),
            ])
            ->values();

        return Inertia::render('admin/orders/picking', [
            'rows' => $rows,
            'orders' => $included->modelKeys(),
            'cancelled' => $orders->diff($included)->modelKeys(),
        ]);
    }

    /** @return Collection<int, Order> */
    private function orders(Request $request): Collection
    {
        $request->validate([
            'ids' => ['required', 'array', 'max:'.self::MAX],
            'ids.*' => ['integer', 'distinct'],
        ]);

        return Order::query()->whereKey($request->collect('ids')->map(fn ($id): int => (int) $id)->all())->orderBy('id')->get();
    }
}
