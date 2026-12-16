<?php

namespace App\Http\Controllers;

use App\Actions\Orders\RequestPaymentQr;
use App\Actions\Orders\SettlePayment;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PayWay\PayWay;
use App\Services\PayWay\SimulatedPayWay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    /** Ask for the QR code again, after PayWay could not be reached. */
    public function store(Request $request, Order $order, RequestPaymentQr $requestQr): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()?->id && $order->payment !== null, 404);

        $requestQr->handle($order->payment);

        return to_route('orders.show', $order);
    }

    /**
     * PayWay calls this after a payment. Anyone can call it, so we believe
     * nothing in it and only use it as a hint to ask PayWay ourselves.
     */
    public function callback(Request $request, SettlePayment $settlePayment): JsonResponse
    {
        $tranId = $request->input('tran_id');
        $payment = is_string($tranId) ? Payment::query()->firstWhere('tran_id', $tranId) : null;

        if ($payment !== null) {
            $settlePayment->handle($payment);
        }

        return response()->json(['status' => 'ok']);
    }

    /** The pretend bank app. The signed link in the QR code is the only way in. */
    public function simulator(Payment $payment, PayWay $payWay): Response
    {
        abort_unless($payWay instanceof SimulatedPayWay, 404);

        return Inertia::render('shop/simulated-payment', [
            'orderId' => $payment->order_id,
            'total' => $payment->order->total,
            'state' => strtolower($payWay->state($payment)->name),
        ]);
    }

    public function simulate(Payment $payment, PayWay $payWay, SettlePayment $settlePayment): RedirectResponse
    {
        abort_unless($payWay instanceof SimulatedPayWay, 404);

        $payWay->pay($payment);
        $settlePayment->handle($payment);

        return back();
    }
}
