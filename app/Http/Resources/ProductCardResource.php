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
            'price_from' => $this->price_from,
            'category' => $this->category?->name,
            'options' => (int) $this->getAttribute('variants_count'),
            'in_stock' => $this->getAttribute('variants_sum_stock') > 0,
        ];
    }
}
