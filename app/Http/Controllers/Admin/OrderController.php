<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load('items:id,order_id,product_name,variant_name,price,quantity', 'user:id,email');

        return Inertia::render('admin/orders/show', [
            'order' => $order->only(['id', 'status', 'total', 'name', 'phone', 'address', 'city', 'note', 'items', 'created_at']),
            'email' => $order->user?->email,
            'next' => $order->status->next(),
        ]);
    }

    public function update(Request $request, Order $order, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)]]);
        $status = OrderStatus::from($request->string('status')->toString());

        $changeStatus->handle($order, $status);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Order #{$order->id} is now {$status->value}."]);

        return back();
    }
}
