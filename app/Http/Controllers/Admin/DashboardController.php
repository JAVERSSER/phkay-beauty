<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Services\MonthlyFinances;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(MonthlyFinances $finances): Response
    {
        return Inertia::render('admin/dashboard', [
            'months' => $finances->latest(6),
            'expected' => $finances->expected(),
            'stock' => [
                'pieces' => (int) ProductVariant::query()->sum('stock'),
                'value' => (int) ProductVariant::query()->selectRaw('sum(1.0 * stock * price) as value')->value('value'),
                'low' => ProductVariant::query()->low()->count(),
                'lowest' => ProductVariant::query()->low()->with('product:id,name,slug')->orderBy('stock')->orderBy('id')->limit(5)->get()
                    ->map(fn (ProductVariant $variant): array => [
                        ...$variant->only(['id', 'name', 'stock']),
                        'product' => $variant->product?->only(['name', 'slug']),
                    ]),
            ],
            'feedback' => [
                'count' => Review::query()->count(),
                'average' => round((float) Review::query()->avg('rating'), 1),
                'latest' => Review::query()->with(['product:id,name', 'user:id,name'])->latest()->latest('id')->limit(5)->get()
                    ->map(fn (Review $review): array => [
                        ...$review->only(['id', 'rating', 'comment', 'created_at']),
                        'customer' => $review->user?->name,
                        'product' => $review->product?->name,
                    ]),
            ],
        ]);
    }
}
