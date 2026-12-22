<?php

namespace App\Models;

use App\Enums\DeliveryCompany;
use App\Enums\OrderStatus;
use App\Services\PhoneNumber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property OrderStatus $status
 * @property int $total
 * @property int $delivery_fee
 * @property string $name
 * @property string $phone
 * @property string $address
 * @property string $city
 * @property string|null $note
 * @property bool $contact_telegram
 * @property DeliveryCompany|null $delivery_company
 * @property string|null $tracking_number
 * @property Carbon|null $created_at
 * @property-read Payment|null $payment
 */
#[Fillable(['user_id', 'status', 'total', 'delivery_fee', 'name', 'phone', 'address', 'city', 'note', 'contact_telegram', 'delivery_company', 'tracking_number'])]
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
     * The delivery timeline, oldest first.
     *
     * @return HasMany<OrderUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(OrderUpdate::class)->oldest()->oldest('id');
    }

    /**
     * The timeline as the order pages show it.
     *
     * @return list<array{id: int, status: OrderStatus|null, location: string|null, created_at: Carbon|null}>
     */
    public function timeline(): array
    {
        return array_values($this->updates()->get(['id', 'status', 'location', 'created_at'])
            ->map(fn (OrderUpdate $update): array => $update->only(['id', 'status', 'location', 'created_at']))
            ->all());
    }

    /**
     * The online payment. Cash orders have none.
     *
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** The customer chose to pay online and the money is not here yet. */
    public function awaitsPayment(): bool
    {
        return $this->status === OrderStatus::Pending && $this->payment !== null && $this->payment->paid_at === null;
    }

    /** Until we confirm the order, and only while no money has arrived. */
    public function customerCanCancel(): bool
    {
        return $this->status === OrderStatus::Pending && $this->payment?->paid_at === null;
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

    /**
     * Find orders by number (#12 or 12), customer name, phone or tracking number.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        // Treat % and _ as normal characters, like the product search.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function (Builder $query) use ($term, $like): void {
            $query->whereRaw("lower(name) like lower(?) escape '!'", [$like])
                ->orWhereRaw("lower(tracking_number) like lower(?) escape '!'", [$like]);

            if (preg_match('/^#?\s*(\d{1,9})$/', $term, $matches) === 1) {
                $query->orWhereKey((int) $matches[1]);
            }

            // Saved as the customer typed it, like 012 345 678 or +855 12-345-678, so only
            // the digits are compared, and without the 0 or +855 in front.
            $phone = PhoneNumber::normalize($term);
            $digits = $phone !== null ? substr($phone, 4) : (string) preg_replace('/\D/', '', $term);

            if (strlen($digits) >= 6) {
                $query->orWhereRaw("replace(replace(replace(replace(phone, ' ', ''), '-', ''), '(', ''), ')', '') like ?", ["%{$digits}%"]);
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'contact_telegram' => 'boolean', 'delivery_company' => DeliveryCompany::class];
    }
}
