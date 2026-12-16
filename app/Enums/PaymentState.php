<?php

namespace App\Enums;

/** What ABA PayWay says about a payment. */
enum PaymentState
{
    case Open;
    case Paid;
    /** Can never be paid any more: cancelled, or unknown to PayWay. */
    case Dead;
}
