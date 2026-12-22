<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentState;
use App\Exceptions\PayWayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PayWay\PayWay;
use App\Services\Telegram\AdminAlerts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SettlePayment
{
    public function __construct(private PayWay $payWay, private ChangeOrderStatus $changeStatus, private AdminAlerts $alerts) {}

    /**
     * Bring an unpaid order up to date with ABA PayWay: mark it as paid
     * and confirmed, or cancel it and return the stock when the time is over. Safe to repeat.
     *
     * @param  bool  $cancel  Cancel now, without waiting for the time limit
     *
     * @throws PayWayException when PayWay gives no clear answer; nothing changes then
     */
    public function handle(Payment $payment, bool $cancel = false): void
    {
        $payment->refresh();

        if (! $payment->order->awaitsPayment()) {
            return;
        }

        $cancel = $cancel || $payment->expires_at->isPast();

        // Without a QR code nobody can have paid.
        if ($payment->qr !== null) {
            if ($this->payWay->state($payment) === PaymentState::Paid) {
                $this->markPaid($payment);

                return;
            }

            if ($cancel) {
                // Close first, then look again: the customer may have paid in
                // the moment between the two.
                $closed = $this->payWay->close($payment);
                $state = $this->payWay->state($payment);

                if ($state === PaymentState::Paid) {
                    $this->markPaid($payment);

                    return;
                }

                if (! $closed && $state !== PaymentState::Dead) {
                    throw new PayWayException("PayWay payment {$payment->tran_id} could not be closed.");
                }
            }
        }

        if ($cancel) {
            $this->cancel($payment);
        }
    }

    private function markPaid(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            $paid = Payment::query()->whereKey($payment->id)->whereNull('paid_at')->update(['paid_at' => now()]);

            // Paid means the shop can start packing, so nobody has to confirm it.
            if ($paid === 1 && $order->status === OrderStatus::Pending) {
                $this->changeStatus->handle($order, OrderStatus::Confirmed);
                // Only once saved: the transaction may still be undone and tried again.
                DB::afterCommit(fn () => $this->alerts->newOrder($order));
            }

            if ($paid === 1 && $order->status === OrderStatus::Cancelled) {
                Log::critical("Order {$order->id} was paid after it was cancelled. Refund PayWay payment {$payment->tran_id}.");
                DB::afterCommit(fn () => $this->alerts->paidAfterCancel($order, $payment->tran_id));
            }
        }, attempts: 3);
    }

    private function cancel(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            if ($order->awaitsPayment()) {
                $this->changeStatus->handle($order, OrderStatus::Cancelled);
            }
        }, attempts: 3);
    }
}
