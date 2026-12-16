<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type VariantData array{id: int|null, name: string, sku: string, price: int, original_price: int|null, stock: int, seen_stock: int, color: string|null}
 * @phpstan-type ProductData array{category_id: int, name: string, description: string, artwork: string, color: string, is_active: bool, routine_step: int|null}
 */
class SaveProduct
{
    /**
     * Create or update a product together with its options.
     *
     * @param  ProductData  $data
     * @param  list<VariantData>  $variants
     */
    public function handle(Product $product, array $data, array $variants): Product
    {
        return DB::transaction(function () use ($product, $data, $variants): Product {
            $product->fill($data);

            // Keep the address of an existing product, so old links still work.
            if (! $product->exists) {
                $product->slug = $this->uniqueSlug($data['name']);
            }

            $product->save();

            $existing = $product->variants()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $kept = array_column($variants, 'id');

            foreach ($existing->except(array_filter($kept)) as $removed) {
                $removed->delete();
            }

            foreach ($variants as $index => $row) {
                $variant = $existing->get($row['id'] ?? 0) ?? new ProductVariant(['product_id' => $product->id, 'stock' => 0]);

                $variant->fill([
                    'name' => $row['name'],
                    'sku' => $row['sku'],
                    'price' => $row['price'],
                    'original_price' => $row['original_price'],
                    'color' => $row['color'],
                    'stock' => $this->newStock($variant, $row, $index),
                ])->save();
            }

            return $product;
        }, attempts: 3);
    }

    /**
     * Apply the admin's change as a difference, not as a final number.
     *
     * Example: the form showed 10 and the admin typed 15 (+5). If customers
     * bought 3 in the meantime, the result is 7 + 5 = 12, not 15.
     *
     * @param  VariantData  $row
     */
    private function newStock(ProductVariant $variant, array $row, int $index): int
    {
        $stock = $variant->stock + $row['stock'] - ($variant->exists ? $row['seen_stock'] : 0);

        if ($stock < 0) {
            throw ValidationException::withMessages([
                "variants.{$index}.stock" => "Customers bought some while you were editing. {$variant->stock} left now.",
            ]);
        }

        return $stock;
    }

    private function uniqueSlug(string $name): string
    {
        // Names written only in Khmer may give an empty slug.
        $base = Str::slug($name) ?: 'product';
        $slug = $base;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }
}
