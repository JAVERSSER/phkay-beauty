<?php

use App\Actions\Orders\SettlePayment;
use App\Enums\OrderStatus;
use App\Exceptions\PayWayException;
use App\Models\Payment;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Finds payments of customers who closed the page, and cancels orders whose
// time is over so their items can be sold again.
Artisan::command('payments:settle', function (SettlePayment $settlePayment) {
    Payment::query()
        ->whereNull('paid_at')
        ->whereRelation('order', 'status', OrderStatus::Pending)
        ->eachById(function (Payment $payment) use ($settlePayment): void {
            try {
                $settlePayment->handle($payment);
            } catch (PayWayException $exception) {
                report($exception); // The next run tries again.
            }
        });
})->purpose('Check unpaid ABA payments and cancel expired orders');

Schedule::command('payments:settle')->everyMinute()->withoutOverlapping(10);
