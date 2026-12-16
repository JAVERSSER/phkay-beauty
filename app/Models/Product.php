<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\RoutineStep;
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
 * @property string|null $photo
 * @property string|null $hover_photo
 * @property int $price_from
 * @property bool $is_active
 * @property RoutineStep|null $routine_step
 */
#[Fillable(['category_id', 'name', 'slug', 'description', 'artwork', 'color', 'photo', 'hover_photo', 'price_from', 'is_active', 'routine_step'])]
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

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Only customers who really received the product may review it. */
    public function wasDeliveredTo(?User $user): bool
    {
        return $user !== null && Order::query()
            ->where('user_id', $user->id)
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn ($query) => $query->whereIn('product_variant_id', $this->variants()->select('id')))
            ->exists();
    }

    /**
     * Addresses of the photos, the main one first. Photos on our own disk have no
     * domain, so they keep working when the address of the shop changes.
     *
     * @return list<string>
     */
    public function photos(): array
    {
        return array_map(
            fn (string $path): string => config()->string('filesystems.photos_url')."/{$path}",
            array_values(array_filter([$this->photo, $this->hover_photo])),
        );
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
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->with([
                'category:id,name,slug',
                'variants' => fn ($query) => $query
                    ->select(['id', 'product_id', 'name', 'price', 'original_price', 'stock'])
                    ->orderBy('id'),
            ]);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        // Treat % and _ typed by the customer as normal characters.
        // lower() because PostgreSQL, unlike SQLite, sees capital letters as different.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);

        $query->whereRaw("lower(name) like lower(?) escape '!'", ["%{$escaped}%"]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'routine_step' => RoutineStep::class];
    }
}
