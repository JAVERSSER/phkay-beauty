<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ChangeOrderStatus;
use App\Actions\Orders\SettlePayment;
use App\Enums\OrderStatus;
use App\Exceptions\PayWayException;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use App\Services\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /** The customer's own orders, newest first. */
    public function index(Request $request): Response
    {
        $orders = Order::query()
            ->where('user_id', $request->user()?->id)
            ->withSum('items', 'quantity')
            ->latest()
            ->latest('id')
            ->paginate(10);

        return Inertia::render('shop/orders', [
            'orders' => $this->page($orders, fn (Order $order): array => $order->summary()),
        ]);
    }

    public function show(Request $request, Order $order, SettlePayment $settlePayment): Response
    {
        // 404 instead of 403, so nobody can discover which orders exist.
        abort_unless($order->user_id === $request->user()?->id, 404);

        // The page reloads this every few seconds while the customer pays.
        if ($order->payment !== null && $order->awaitsPayment()) {
            try {
                $settlePayment->handle($order->payment);
            } catch (PayWayException $exception) {
                report($exception);
            }

            $order->refresh();
        }

        $payment = $order->payment;

        $order->load('items:id,order_id,product_name,variant_name,price,quantity');

        return Inertia::render('shop/order', [
            'order' => $order->only(['id', 'status', 'total', 'delivery_fee', 'name', 'phone', 'address', 'city', 'note', 'delivery_company', 'tracking_number', 'items', 'created_at']),
            'toReview' => $order->status === OrderStatus::Delivered ? $this->toReview($order) : [],
            'canCancel' => $order->customerCanCancel(),
            'timeline' => $order->timeline(),
            'payment' => $payment?->only(['paid_at', 'expires_at', 'deeplink']),
            // Only sent once: the reloads while waiting ask for the rest.
            'qr' => fn () => $payment?->qr !== null && $order->awaitsPayment() ? QrCode::svg($payment->qr) : null,
        ]);
    }

    /** Proof of an online payment, made to be printed or saved as a PDF. */
    public function receipt(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()?->id && $order->payment?->paid_at !== null, 404);

        $order->load('items:id,order_id,product_name,variant_name,price,quantity');

        return Inertia::render('shop/receipt', [
            'order' => $order->only(['id', 'total', 'delivery_fee', 'name', 'phone', 'address', 'city', 'items']),
            'payment' => $order->payment->only(['tran_id', 'paid_at']),
        ]);
    }

    /** Customers can cancel a pending order themselves, unless it is already paid. */
    public function cancel(Request $request, Order $order, SettlePayment $settlePayment, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()?->id, 404);

        if ($order->payment !== null && $order->awaitsPayment()) {
            try {
                $settlePayment->handle($order->payment, cancel: true);
            } catch (PayWayException $exception) {
                report($exception);

                return $this->cancelResult($order, 'error', __('ABA could not be reached, so your order is not cancelled. Please try again.'));
            }
        } elseif ($order->payment === null) {
            DB::transaction(function () use ($order, $changeStatus): void {
                // Check under a lock: an admin may confirm it at this moment.
                $current = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($current->customerCanCancel()) {
                    $changeStatus->handle($current, OrderStatus::Cancelled);
                }
            }, attempts: 3);
        }

        // The customer may have paid, or an admin may have changed the order,
        // while the question was still on the screen.
        return $order->refresh()->status === OrderStatus::Cancelled
            ? $this->cancelResult($order, 'success', __('Your order is cancelled.'))
            : $this->cancelResult($order, 'error', __('This order can no longer be cancelled here.'));
    }

    /** Fill the cart with the items of an old order, at the prices of today. */
    public function again(Request $request, Order $order, Cart $cart): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()?->id, 404);

        ['found' => $found, 'missing' => $missing] = $cart->addOrder($order);

        if (! $found) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('These items are not available right now.')]);

            return back();
        }

        // At the top, because the cart has its checkout button at the bottom.
        Inertia::flash('toast', ['position' => 'top-center'] + ($missing === []
            ? ['type' => 'success', 'message' => __('The items from your order are in your cart.')]
            : ['type' => 'warning', 'message' => __('We do not have enough of: :products. The rest is in your cart.', ['products' => implode(', ', $missing)])]));

        return to_route('cart.index');
    }

    /**
     * Products of this order the customer has not reviewed yet.
     *
     * @return list<array{name: string, slug: string}>
     */
    private function toReview(Order $order): array
    {
        return array_values(Product::query()
            ->where('is_active', true)
            ->whereHas('variants', fn ($query) => $query->whereIn('id', $order->items()->select('product_variant_id')))
            ->whereDoesntHave('reviews', fn ($query) => $query->where('user_id', $order->user_id))
            ->orderBy('id')
            ->get()
            ->map(fn (Product $product): array => ['name' => $product->name, 'slug' => $product->slug])
            ->all());
    }

    private function cancelResult(Order $order, string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('orders.show', $order);
    }
}
