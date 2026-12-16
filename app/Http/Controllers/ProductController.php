<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductCardResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private const PER_PAGE = 12;

    /** How many products the live search shows before "Show all results". */
    private const SEARCH_RESULTS = 8;

    /** How many of the newest reviews a product page shows. */
    private const REVIEWS = 20;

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

        $products = $this->matching($filters)
            ->forCards()
            ->orderBy($column, $direction)
            // Tie-breaker, so equal prices never jump between pages.
            ->orderBy('id', $direction)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('shop/products', [
            'products' => $this->page($products, fn (Product $product): array => ProductCardResource::make($product)->resolve()),
            'categories' => $this->categories(),
            'filters' => $filters,
            'priceBounds' => $this->priceBounds(),
        ]);
    }

    /** How many products the Filter panel would show. */
    public function count(Request $request): JsonResponse
    {
        return response()->json(['count' => $this->matching($this->filters($request))->count()]);
    }

    /**
     * Results for the Search tab, which updates while the customer types. It
     * opens on any page, so it also gets what the Filter panel needs.
     */
    public function search(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        [$column, $direction] = self::SORTS[$filters['sort']];

        $products = $this->matching($filters)
            ->forCards()
            ->orderBy($column, $direction)
            ->orderBy('id', $direction)
            ->paginate(self::SEARCH_RESULTS);

        return response()->json([
            'total' => $products->total(),
            'products' => ProductCardResource::collection($products->items())->resolve(),
            'categories' => $this->categories(),
            'priceBounds' => $this->priceBounds(),
        ]);
    }

    public function show(Request $request, Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'category:id,name,slug',
            'variants' => fn ($query) => $query
                ->select(['id', 'product_id', 'name', 'price', 'original_price', 'stock', 'color'])
                ->orderBy('id'),
        ]);

        $product->loadCount('reviews')->loadAvg('reviews', 'rating');
        $user = $request->user();

        return Inertia::render('shop/product', [
            'product' => [
                ...$product->only(['id', 'name', 'slug', 'description', 'artwork', 'color', 'category', 'variants', 'routine_step']),
                'photos' => $product->photos(),
            ],
            'rating' => round((float) $product->getAttribute('reviews_avg_rating'), 1),
            'reviewsCount' => (int) $product->getAttribute('reviews_count'),
            'reviews' => $product->reviews()->with('user:id,name')->latest()->latest('id')->limit(self::REVIEWS)->get()
                ->map(fn (Review $review): array => [
                    ...$review->only(['id', 'rating', 'comment', 'created_at']),
                    'author' => $review->author(),
                ]),
            'canReview' => $product->wasDeliveredTo($user),
            'ownReview' => $user === null ? null : $product->reviews()->where('user_id', $user->id)->first(['rating', 'comment']),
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
     * Products customers may see that match the filters.
     *
     * @param  array{q: string, category: string, min: string, max: string, in_stock: bool, ...}  $filters
     * @return Builder<Product>
     */
    private function matching(array $filters): Builder
    {
        return Product::query()
            ->where('is_active', true)
            ->when($filters['q'] !== '', fn ($query) => $query->search($filters['q']))
            ->when($filters['category'] !== '', fn ($query) => $query->whereRelation('category', 'slug', $filters['category']))
            // The price on the card: the cheapest option of the product.
            ->when($filters['min'] !== '', fn ($query) => $query->where('price_from', '>=', $this->cents($filters['min'])))
            ->when($filters['max'] !== '', fn ($query) => $query->where('price_from', '<=', $this->cents($filters['max'])))
            ->when($filters['in_stock'], fn ($query) => $query->whereRelation('variants', 'stock', '>', 0));
    }

    /** @return Collection<int, Category> */
    private function categories(): Collection
    {
        return Category::query()->orderBy('position')->get(['id', 'name', 'slug', 'description']);
    }

    /**
     * The ends of the price slider in whole dollars, rounded outwards so that
     * every product fits between them.
     *
     * @return array{min: int, max: int}
     */
    private function priceBounds(): array
    {
        $prices = Product::query()->where('is_active', true);

        return [
            'min' => (int) floor((int) $prices->min('price_from') / 100),
            'max' => (int) ceil((int) $prices->max('price_from') / 100),
        ];
    }

    /**
     * Read filters from the URL. Anything unexpected falls back to a default.
     *
     * @return array{q: string, category: string, sort: key-of<self::SORTS>, min: string, max: string, in_stock: bool}
     */
    private function filters(Request $request): array
    {
        $text = function (string $key) use ($request): string {
            $value = $request->query($key);

            return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
        };
        // Dollars with at most two decimals, such as "10" or "7.50".
        $price = fn (string $key): string => preg_match('/^\d{1,6}(\.\d{1,2})?$/', $text($key)) === 1 ? $text($key) : '';
        $sort = $text('sort');
        $min = $price('min');
        $max = $price('max');

        // "From 20 to 10" can only mean 10 to 20.
        if ($min !== '' && $max !== '' && (float) $min > (float) $max) {
            [$min, $max] = [$max, $min];
        }

        return [
            'q' => $text('q'),
            'category' => $text('category'),
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'newest',
            'min' => $min,
            'max' => $max,
            'in_stock' => $request->boolean('in_stock'),
        ];
    }

    private function cents(string $dollars): int
    {
        return (int) round((float) $dollars * 100);
    }
}
