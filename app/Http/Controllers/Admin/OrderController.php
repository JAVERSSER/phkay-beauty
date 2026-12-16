<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ChangeOrderStatus;
use App\Actions\Orders\SettlePayment;
use App\Enums\DeliveryCompany;
use App\Enums\OrderStatus;
use App\Exceptions\PayWayException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $value = $request->query('status');
        $status = is_string($value) ? OrderStatus::tryFrom($value) : null;

        $orders = Order::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->withSum('items', 'quantity')
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/orders/index', [
            'orders' => $this->page($orders, fn (Order $order): array => $order->summary() + [
                'name' => $order->name,
                'city' => $order->city,
            ]),
            'counts' => Order::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'statuses' => array_column(OrderStatus::cases(), 'value'),
            'status' => $status,
            'lowStock' => ProductVariant::query()->low()->count(),
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load('items:id,order_id,product_name,variant_name,price,quantity', 'user:id,email,telegram_username');

        return Inertia::render('admin/orders/show', [
            'order' => $order->only(['id', 'status', 'total', 'delivery_fee', 'name', 'phone', 'contact_telegram', 'address', 'city', 'note', 'delivery_company', 'tracking_number', 'items', 'created_at']),
            'deliveryCompanies' => array_column(DeliveryCompany::cases(), 'value'),
            'email' => $order->user?->email,
            'telegram' => $order->user?->telegram_username,
            'accountDeleted' => $order->user === null,
            'next' => $order->status->next(),
            'payment' => $order->payment?->only(['tran_id', 'paid_at']),
        ]);
    }

    public function update(Request $request, Order $order, ChangeOrderStatus $changeStatus, SettlePayment $settlePayment): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)]]);
        $status = OrderStatus::from($request->string('status')->toString());

        if ($status === OrderStatus::Cancelled && $order->payment !== null && $order->awaitsPayment()) {
            $this->cancelUnpaid($order->payment, $settlePayment);
        } else {
            $changeStatus->handle($order, $status);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Order #{$order->id} is now {$status->value}."]);

        return back();
    }

    /** The QR code must stop working before the items go back in stock. */
    private function cancelUnpaid(Payment $payment, SettlePayment $settlePayment): void
    {
        try {
            $settlePayment->handle($payment, cancel: true);
        } catch (PayWayException $exception) {
            report($exception);

            throw ValidationException::withMessages(['status' => 'ABA could not be reached, so the order is not cancelled. Please try again.']);
        }

        if ($payment->refresh()->paid_at !== null) {
            throw ValidationException::withMessages(['status' => 'The customer has just paid this order, so it is not cancelled.']);
        }
    }
}
