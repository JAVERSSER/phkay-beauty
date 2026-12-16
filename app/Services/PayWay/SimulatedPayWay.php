<?php

namespace App\Services\PayWay;

use App\Enums\PaymentState;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/**
 * A stand-in for ABA PayWay, to try the scan without a merchant account.
 *
 * Its QR code opens a page of this shop with a "pay" button. No real money
 * moves and ABA is never called. It cannot be used in production.
 */
class SimulatedPayWay extends PayWay
{
    public function __construct()
    {
        parent::__construct('', '', '');
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function createQr(Payment $payment): array
    {
        $url = URL::temporarySignedRoute('payway.simulator', $payment->expires_at, ['payment' => $payment->tran_id]);

        return ['qr' => $url, 'deeplink' => $url];
    }

    public function state(Payment $payment): PaymentState
    {
        return match (Cache::get($this->key($payment))) {
            'paid' => PaymentState::Paid,
            'closed' => PaymentState::Dead,
            default => PaymentState::Open,
        };
    }

    public function close(Payment $payment): bool
    {
        return Cache::add($this->key($payment), 'closed', now()->addDay());
    }

    /** What the pretend bank app does when the customer presses "pay". */
    public function pay(Payment $payment): bool
    {
        return Cache::add($this->key($payment), 'paid', now()->addDay());
    }

    private function key(Payment $payment): string
    {
        return "simulated-payway:{$payment->tran_id}";
    }
}
