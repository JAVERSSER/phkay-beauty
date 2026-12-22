<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One step on the delivery timeline: a status change, or where the parcel has arrived.
 *
 * @property int $id
 * @property int $order_id
 * @property OrderStatus|null $status
 * @property string|null $location
 * @property Carbon|null $created_at
 */
#[Fillable(['status', 'location'])]
class OrderUpdate extends Model
{
    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class];
    }
}
