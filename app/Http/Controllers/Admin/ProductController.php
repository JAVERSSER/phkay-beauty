<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\SaveProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $value = $request->query('q');
        $search = is_string($value) ? mb_substr(trim($value), 0, 100) : '';

        $low = $request->boolean('low');
        // From the categories page.
        $category = Category::query()->find($request->integer('category') ?: null, ['id', 'name']);

        $products = Product::query()
            ->with('category:id,name')
            ->withSum('variants', 'stock')
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($category, fn ($query) => $query->where('category_id', $category->id))
            ->with(['variants' => fn ($query) => $query
                ->where('stock', '<=', config()->integer('shop.low_stock'))
                ->orderBy('id')])
            ->when($low, fn ($query) => $query->where('is_active', true)->whereRelation('variants', 'stock', '<=', config()->integer('shop.low_stock')))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/products/index', [
            'products' => $this->page($products, fn (Product $product): array => [
                ...$product->only(['id', 'name', 'slug', 'artwork', 'color', 'price_from', 'is_active']),
                'photos' => $product->photos(),
                'category' => $product->category?->name,
                'stock' => (int) $product->getAttribute('variants_sum_stock'),
                'low' => $product->variants->map(fn (ProductVariant $variant): array => $variant->only(['id', 'name', 'stock'])),
            ]),
            'q' => $search,
            'low' => $low,
            'category' => $category,
            'lowStock' => ProductVariant::query()->low()->count(),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        $product = $save->handle(new Product, $request->product(), $request->variants(), $request->photos());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$product->name} was added."]);

        return to_route('admin.products.index');
    }

    public function edit(Product $product): Response
    {
        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        $save->handle($product, $request->product(), $request->variants(), $request->photos());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$product->name} was saved."]);

        return to_route('admin.products.index');
    }

    private function form(?Product $product): Response
    {
        return Inertia::render('admin/products/form', [
            'product' => $product ? [
                ...$product->only(['id', 'category_id', 'name', 'slug', 'description', 'artwork', 'color', 'photo', 'hover_photo', 'is_active', 'routine_step']),
                'variants' => $product->variants()->orderBy('id')->get()->map(
                    fn (ProductVariant $variant): array => $variant->only(['id', 'name', 'sku', 'price', 'original_price', 'stock', 'color']),
                ),
            ] : null,
            'categories' => Category::query()->orderBy('position')->get(['id', 'name']),
            'artworks' => Product::ARTWORKS,
            'photosUrl' => config('filesystems.photos_url'),
        ]);
    }
}
