<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing a customer can actually buy: a shade or a size.
 *
 * @property int $id
 * @property int $product_id
 * @property string $name
 * @property string $sku
 * @property int $price
 * @property int|null $original_price The price before the discount
 * @property int $stock
 * @property string|null $color
 */
#[Fillable(['product_id', 'name', 'sku', 'price', 'original_price', 'stock', 'color'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn (ProductVariant $variant) => $variant->product?->refreshPriceFrom());
        static::deleted(fn (ProductVariant $variant) => $variant->product?->refreshPriceFrom());
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Almost or completely sold out, in products customers can see.
     *
     * @param  Builder<ProductVariant>  $query
     */
    public function scopeLow(Builder $query): void
    {
        $query->where('stock', '<=', config()->integer('shop.low_stock'))
            ->whereRelation('product', 'is_active', true);
    }
}
