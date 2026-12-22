<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /** Periods the top products list can cover, in days. Null is all time. */
    private const PERIODS = ['7' => 7, '30' => 30, 'all' => null];

    public function index(Request $request): Response
    {
        $period = array_key_exists((string) $request->query('period'), self::PERIODS) ? (string) $request->query('period') : 'all';

        $reviews = Review::query()
            ->with(['product:id,name,slug', 'user:id,name'])
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/reviews/index', [
            'reviews' => $this->page($reviews, fn (Review $review): array => [
                ...$review->only(['id', 'rating', 'comment', 'created_at']),
                'customer' => $review->user?->name,
                'product' => $review->product?->only(['name', 'slug']),
            ]),
            'period' => $period,
            'topProducts' => $this->topProducts(self::PERIODS[$period]),
        ]);
    }

    /**
     * The products customers ordered most, by pieces, with their stars, so a
     * best seller with poor reviews stands out. Cancelled orders do not count.
     *
     * @return list<array{id: int, name: string, slug: string, artwork: string, color: string, photos: list<string>, sold: int, rating: float|null, reviews: int}>
     */
    private function topProducts(?int $days): array
    {
        $sold = OrderItem::query()
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->when($days, fn ($query, int $days) => $query->where('orders.created_at', '>=', now()->subDays($days)))
            ->groupBy('product_variants.product_id')
            ->selectRaw('product_variants.product_id, sum(order_items.quantity) as sold')
            ->orderByDesc('sold')
            ->limit(10)
            ->pluck('sold', 'product_id');

        $products = Product::query()
            ->whereKey($sold->keys())
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->get()
            ->keyBy('id');

        $top = [];
        foreach ($sold as $id => $pieces) {
            $product = $products->get($id);
            if ($product === null) {
                continue;
            }
            $average = $product->getAttribute('reviews_avg_rating');
            $top[] = [
                ...$product->only(['id', 'name', 'slug', 'artwork', 'color']),
                'photos' => $product->photos(),
                'sold' => (int) $pieces,
                'rating' => $average === null ? null : round((float) $average, 1),
                'reviews' => (int) $product->getAttribute('reviews_count'),
            ];
        }

        return $top;
    }

    /** For insults, spam and private information. */
    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The review was deleted.']);

        return back();
    }
}
