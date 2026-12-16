<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The small version of a product used in grids. Use with Product::forCards().
 *
 * @mixin Product
 */
class ProductCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'artwork' => $this->artwork,
            'color' => $this->color,
            'photos' => $this->photos(),
            'price_from' => $this->price_from,
            'category' => $this->category?->name,
            'variants' => $this->variants->map->only(['id', 'name', 'price', 'original_price', 'stock'])->all(),
            'rating' => round((float) $this->getAttribute('reviews_avg_rating'), 1),
            'reviews_count' => (int) $this->getAttribute('reviews_count'),
            'in_stock' => $this->variants->sum('stock') > 0,
        ];
    }
}
