<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An online payment through ABA PayWay.
 *
 * @property int $id
 * @property int $order_id
 * @property string $tran_id
 * @property string|null $qr
 * @property string|null $deeplink
 * @property Carbon $expires_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property-read Order $order
 */
#[Fillable(['tran_id', 'qr', 'deeplink', 'expires_at', 'paid_at'])]
class Payment extends Model
{
    /** How long a customer can pay. Their items are reserved for this time. */
    public const int MINUTES = 15;

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * A new transaction id and a full time limit. PayWay accepts each id once,
     * so every request for a QR code needs its own.
     *
     * @return array{tran_id: string, expires_at: \DateTimeInterface}
     */
    public static function newAttempt(): array
    {
        return ['tran_id' => Str::upper(Str::random(20)), 'expires_at' => now()->addMinutes(self::MINUTES)];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }
}
