<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function index(): Response
    {
        $lines = $this->cart->lines();

        return Inertia::render('shop/cart', [
            'lines' => $lines,
            'subtotal' => Cart::total($lines),
            'deliveryFee' => Order::DELIVERY_FEE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $this->cart->add(ProductVariant::query()->findOrFail((int) $data['variant_id']), (int) $data['quantity']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Added to your cart.'),
            'action' => ['label' => __('View cart'), 'url' => route('cart.index', absolute: false)],
        ]);

        return back();
    }

    public function update(Request $request, ProductVariant $variant): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000']]);

        $this->cart->set($variant, (int) $data['quantity']);

        return back();
    }

    public function destroy(int $variant): RedirectResponse
    {
        $this->cart->remove($variant);

        return back();
    }
}
