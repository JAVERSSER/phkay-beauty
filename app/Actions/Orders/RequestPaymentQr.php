<?php

namespace App\Actions\Orders;

use App\Exceptions\PayWayException;
use App\Models\Payment;
use App\Services\PayWay\PayWay;
use Illuminate\Support\Facades\Cache;

class RequestPaymentQr
{
    public function __construct(private PayWay $payWay) {}

    /**
     * Get the QR code for a payment. If PayWay is down the order stays, and
     * the customer can ask again from the order page.
     */
    public function handle(Payment $payment): bool
    {
        // One request at a time. Two codes for one order would mean that we
        // only notice the money of the last one.
        Cache::lock("payment-qr:{$payment->id}", 30)->get(function () use ($payment): void {
            $payment->refresh();

            if ($payment->qr !== null || ! $payment->order->awaitsPayment()) {
                return;
            }

            $payment->update(Payment::newAttempt());

            try {
                $payment->update($this->payWay->createQr($payment));
            } catch (PayWayException $exception) {
                report($exception);
            }
        });

        return $payment->refresh()->qr !== null;
    }
}
