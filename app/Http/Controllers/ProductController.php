<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductCardResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private const PER_PAGE = 12;

    /** Allowed sort options: [column, direction]. */
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'price_asc' => ['price_from', 'asc'],
        'price_desc' => ['price_from', 'desc'],
        'name' => ['name', 'asc'],
    ];

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        [$column, $direction] = self::SORTS[$filters['sort']];

        $products = Product::query()
            ->forCards()
            ->when($filters['q'] !== '', fn ($query) => $query->search($filters['q']))
            ->when($filters['category'] !== '', fn ($query) => $query->whereRelation('category', 'slug', $filters['category']))
            ->when($filters['in_stock'], fn ($query) => $query->whereRelation('variants', 'stock', '>', 0))
            ->orderBy($column, $direction)
            // Tie-breaker, so equal prices never jump between pages.
            ->orderBy('id', $direction)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('shop/products', [
            'products' => [
                'data' => ProductCardResource::collection($products->items())->resolve(),
                'total' => $products->total(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'prev_url' => $products->previousPageUrl(),
                'next_url' => $products->nextPageUrl(),
            ],
            'categories' => Category::query()->orderBy('position')->get(['id', 'name', 'slug', 'description']),
            'filters' => $filters,
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'category:id,name,slug',
            'variants' => fn ($query) => $query
                ->select(['id', 'product_id', 'name', 'price', 'stock', 'color'])
                ->orderBy('id'),
        ]);

        return Inertia::render('shop/product', [
            'product' => $product->only(['id', 'name', 'slug', 'description', 'artwork', 'color', 'category', 'variants']),
            'related' => ProductCardResource::collection(
                Product::query()
                    ->forCards()
                    ->where('category_id', $product->category_id)
                    ->whereKeyNot($product->id)
                    ->latest()
                    ->limit(4)
                    ->get(),
            )->resolve(),
        ]);
    }

    /**
     * Read filters from the URL. Anything unexpected falls back to a default.
     *
     * @return array{q: string, category: string, sort: key-of<self::SORTS>, in_stock: bool}
     */
    private function filters(Request $request): array
    {
        $text = function (string $key) use ($request): string {
            $value = $request->query($key);

            return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
        };
        $sort = $text('sort');

        return [
            'q' => $text('q'),
            'category' => $text('category'),
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'newest',
            'in_stock' => $request->boolean('in_stock'),
        ];
    }
}
