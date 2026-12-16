<?php

namespace App\Http\Requests\Admin;

use App\Actions\Products\SaveProduct;
use App\Enums\RoutineStep;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;

/**
 * @phpstan-import-type ProductData from SaveProduct
 * @phpstan-import-type VariantData from SaveProduct
 */
class ProductRequest extends FormRequest
{
    private const COLOR = 'regex:/^#[0-9a-fA-F]{6}$/';

    /** @return array<string, array<int, Enum|In|Exists|Unique|string>> */
    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : 0;

        $rules = [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'artwork' => ['required', Rule::in(Product::ARTWORKS)],
            'color' => ['required', 'string', self::COLOR],
            'photo' => $this->photoRules('photo', $product),
            'hover_photo' => $this->photoRules('hover_photo', $product),
            'is_active' => ['required', 'boolean'],
            'routine_step' => ['nullable', Rule::enum(RoutineStep::class)],
            'variants' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'variants.*' => ['array'],
            // An option id must belong to the product that is being edited.
            'variants.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('product_variants', 'id')->where('product_id', $productId)],
            'variants.*.name' => ['required', 'string', 'max:255'],
            'variants.*.price' => ['required', 'decimal:0,2', 'min:0.01', 'max:100000'],
            'variants.*.original_price' => ['nullable', 'decimal:0,2', 'max:100000', 'gt:variants.*.price'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.seen_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.color' => ['nullable', 'string', self::COLOR],
        ];

        foreach ($this->rows() as $index => $row) {
            $id = is_array($row) ? ($row['id'] ?? null) : null;

            $rules["variants.{$index}.sku"] = [
                'required', 'string', 'max:50', 'distinct:ignore_case',
                Rule::unique('product_variants', 'sku')->ignore(is_numeric($id) ? (int) $id : null),
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'hover_photo' => 'second photo',
            'variants' => 'options',
            'variants.*.name' => 'name',
            'variants.*.sku' => 'SKU',
            'variants.*.price' => 'price',
            'variants.*.original_price' => 'price before discount',
            'variants.*.stock' => 'stock',
            'variants.*.color' => 'color',
        ];
    }

    /** @return ProductData */
    public function product(): array
    {
        return [
            'category_id' => $this->integer('category_id'),
            'name' => $this->string('name')->toString(),
            'description' => $this->string('description')->toString(),
            'artwork' => $this->string('artwork')->toString(),
            'color' => $this->string('color')->toString(),
            'is_active' => $this->boolean('is_active'),
            'routine_step' => $this->filled('routine_step') ? $this->integer('routine_step') : null,
        ];
    }

    /**
     * Photos in the form: a new file, the path of a saved one, or null to remove
     * it. A photo that was not sent is left as it is.
     *
     * @return array<string, UploadedFile|string|null>
     */
    public function photos(): array
    {
        return $this->safe(['photo', 'hover_photo']);
    }

    /** @return list<VariantData> */
    public function variants(): array
    {
        return array_map(fn (array $row): array => [
            'id' => isset($row['id']) ? (int) $row['id'] : null,
            'name' => (string) $row['name'],
            'sku' => (string) $row['sku'],
            // Dollars from the form become whole cents.
            'price' => (int) round((float) $row['price'] * 100),
            'original_price' => isset($row['original_price']) ? (int) round((float) $row['original_price'] * 100) : null,
            'stock' => (int) $row['stock'],
            'seen_stock' => (int) ($row['seen_stock'] ?? $row['stock']),
            'color' => $row['color'] ?? null,
        ], array_values($this->validated('variants')));
    }

    /** @return array<int, In|string> */
    private function photoRules(string $field, mixed $product): array
    {
        if ($this->file($field) !== null) {
            return ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }

        $saved = $product instanceof Product ? array_filter([$product->photo, $product->hover_photo]) : [];

        // Only its own photos, never the path of another file.
        return ['nullable', 'string', Rule::in($saved)];
    }

    /** @return array<array-key, mixed> */
    private function rows(): array
    {
        $rows = $this->input('variants');

        // Cut off absurdly long lists; the max:30 rule then rejects them.
        return is_array($rows) ? array_slice($rows, 0, 31) : [];
    }
}
