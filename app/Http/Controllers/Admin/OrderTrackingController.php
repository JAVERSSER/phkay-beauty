<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryCompany;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OrderTrackingController extends Controller
{
    /** Separate from the status, so a typing mistake can be fixed later. */
    public function __invoke(Request $request, Order $order): RedirectResponse
    {
        $order->update($request->validate([
            'delivery_company' => ['present', 'nullable', Rule::enum(DeliveryCompany::class)],
            'tracking_number' => ['present', 'nullable', 'string', 'max:100'],
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The tracking details were saved.']);

        return back();
    }
}
