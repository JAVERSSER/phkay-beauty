<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReviewController extends Controller
{
    /** Save the review, or change the one this customer wrote before. */
    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);
        abort_unless($product->wasDeliveredTo($request->user()), 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $request->user()?->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thank you for your review.')]);

        return back();
    }
}
