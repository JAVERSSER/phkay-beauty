<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(): Response
    {
        $reviews = Review::query()
            ->with(['product:id,name,slug', 'user:id,name'])
            ->latest()
            ->latest('id')
            ->paginate(20);

        return Inertia::render('admin/reviews/index', [
            'reviews' => $this->page($reviews, fn (Review $review): array => [
                ...$review->only(['id', 'rating', 'comment', 'created_at']),
                'customer' => $review->user?->name,
                'product' => $review->product?->only(['name', 'slug']),
            ]),
        ]);
    }

    /** For insults, spam and private information. */
    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The review was deleted.']);

        return back();
    }
}
