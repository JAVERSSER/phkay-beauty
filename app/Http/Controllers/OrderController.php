<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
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

    public function show(Request $request, Order $order): Response
    {
        // 404 instead of 403, so nobody can discover which orders exist.
        abort_unless($order->user_id === $request->user()?->id, 404);

        $order->load('items:id,order_id,product_name,variant_name,price,quantity');

        return Inertia::render('shop/order', [
            'order' => $order->only(['id', 'status', 'total', 'name', 'phone', 'address', 'city', 'note', 'items', 'created_at']),
        ]);
    }
}
