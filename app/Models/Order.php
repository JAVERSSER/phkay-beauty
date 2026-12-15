<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property OrderStatus $status
 * @property int $total
 * @property string $name
 * @property string $phone
 * @property string $address
 * @property string $city
 * @property string|null $note
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'status', 'total', 'name', 'phone', 'address', 'city', 'note'])]
class Order extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * One row in an order list. Load it with withSum('items', 'quantity').
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total' => $this->total,
            'created_at' => $this->created_at,
            'items' => (int) $this->getAttribute('items_sum_quantity'),
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class];
    }
}
