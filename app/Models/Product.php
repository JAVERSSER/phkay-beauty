<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string $artwork
 * @property string $color
 * @property int $price_from
 * @property bool $is_active
 */
#[Fillable(['category_id', 'name', 'slug', 'description', 'artwork', 'color', 'price_from', 'is_active'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** Built-in illustrations, drawn in product-art.tsx. */
    public const ARTWORKS = ['bottle', 'dropper', 'tube', 'jar', 'compact', 'lipstick', 'brush', 'pouch'];

    /** Use the readable slug in URLs. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** Copy the lowest variant price onto the product. */
    public function refreshPriceFrom(): void
    {
        $this->update(['price_from' => (int) $this->variants()->min('price')]);
    }

    /**
     * Products customers may see, with everything a product card needs.
     * Loading it in one go is what prevents N+1 queries.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeForCards(Builder $query): void
    {
        $query->where('is_active', true)
            ->with([
                'category:id,name,slug',
                'variants' => fn ($query) => $query
                    ->select(['id', 'product_id', 'name', 'price', 'stock'])
                    ->orderBy('id'),
            ]);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        // Treat % and _ typed by the customer as normal characters.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);

        $query->whereRaw("name like ? escape '!'", ["%{$escaped}%"]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
