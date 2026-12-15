<?php

namespace App\Http\Controllers;

use App\Actions\Orders\PlaceOrder;
use App\Http\Requests\CheckoutRequest;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function create(Request $request): Response|RedirectResponse
    {
        $lines = $this->cart->lines();
        $short = array_filter($lines, fn (array $line): bool => $line['quantity'] > $line['stock']);

        // The cart page explains what is wrong and lets the customer fix it.
        if ($lines === [] || $short !== []) {
            $request->session()->reflash();

            return to_route('cart.index');
        }

        return Inertia::render('shop/checkout', ['lines' => $lines, 'total' => Cart::total($lines)]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $order = $placeOrder->handle(
            $request->user(),
            $this->cart->quantities(),
            $request->delivery(),
            $request->integer('total'),
        );

        $this->cart->clear();

        return to_route('orders.show', $order);
    }
}
