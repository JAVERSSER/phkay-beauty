<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Written by a customer who received the product.
 *
 * @property int $id
 * @property int $product_id
 * @property int $user_id
 * @property int $rating
 * @property string|null $comment
 * @property Carbon|null $created_at
 */
#[Fillable(['product_id', 'user_id', 'rating', 'comment'])]
class Review extends Model
{
    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The first word of the name, because reviews are public. Null when the
     * customer has no name yet, only a phone number.
     */
    public function author(): ?string
    {
        $name = trim((string) $this->user?->name);

        return $name === '' || preg_match('/^\+?[\d\s()-]+$/', $name) === 1 ? null : explode(' ', $name)[0];
    }
}
