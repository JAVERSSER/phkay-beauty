<?php

namespace App\Http\Controllers;

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\RequestPaymentQr;
use App\Enums\DeliveryCompany;
use App\Enums\Province;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\Cart;
use App\Services\DeliveryFee;
use App\Services\PayWay\PayWay;
use App\Services\Telegram\AdminAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function create(Request $request, PayWay $payWay): Response|RedirectResponse
    {
        $lines = $this->cart->lines();
        $short = array_filter($lines, fn (array $line): bool => $line['quantity'] > $line['stock']);

        // The cart page explains what is wrong and lets the customer fix it.
        if ($lines === [] || $short !== []) {
            $request->session()->reflash();

            return to_route('cart.index');
        }

        return Inertia::render('shop/checkout', [
            'lines' => $lines,
            'subtotal' => Cart::total($lines),
            'deliveryFees' => DeliveryFee::forCart($lines),
            'deliveryCompanies' => array_column(DeliveryCompany::cases(), 'value'),
            'provinces' => array_column(Province::cases(), 'value'),
            // One to three days from now, on the calendar in Cambodia.
            'shipping' => [
                'from' => now('Asia/Phnom_Penh')->addDay()->format('d/m/Y'),
                'to' => now('Asia/Phnom_Penh')->addDays(3)->format('d/m/Y'),
            ],
            'canPayOnline' => $payWay->isConfigured(),
            // Filled in again, so returning customers only have to check it.
            'lastDelivery' => Order::query()
                ->where('user_id', $request->user()?->id)
                ->latest('id')
                ->first(['name', 'phone', 'address', 'city', 'contact_telegram']),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder, RequestPaymentQr $requestQr, AdminAlerts $alerts): RedirectResponse
    {
        $order = $placeOrder->handle(
            $request->user(),
            $this->cart->quantities(),
            $request->delivery(),
            $request->integer('total'),
            $request->paysOnline(),
        );

        $this->cart->clear();

        // New phone customers have no name yet, only their number.
        if ($order->user?->phone !== null && $order->user->name === $order->user->phone) {
            $order->user->update(['name' => $order->name]);
        }

        // After the order is saved, so a slow bank never holds the stock locks.
        if ($order->payment !== null) {
            $requestQr->handle($order->payment);
        } else {
            // Online orders are announced once they are paid, because many are never paid.
            $alerts->newOrder($order);
        }

        return to_route('orders.show', $order);
    }
}
