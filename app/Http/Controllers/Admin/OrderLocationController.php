<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderUpdate;
use App\Services\Telegram\CustomerMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Tell the customer where the parcel is, such as "Arrived at the Siem Reap branch". */
class OrderLocationController extends Controller
{
    public function store(Request $request, Order $order, CustomerMessages $messages): RedirectResponse
    {
        $data = $request->validate(['location' => ['required', 'string', 'max:150']]);

        if ($order->status !== OrderStatus::Shipped) {
            throw ValidationException::withMessages(['location' => 'Only shipped orders can get a location update.']);
        }

        $order->updates()->create($data);
        $messages->parcelUpdate($order, $data['location']);

        Inertia::flash('toast', ['type' => 'success', 'message' => $messages->canReach($order)
            ? 'The customer got a Telegram message and can see it on their order.'
            : 'The customer can now see where the parcel is.']);

        return back();
    }

    /** For a typing mistake. Status changes stay on the timeline. */
    public function destroy(Order $order, OrderUpdate $update): RedirectResponse
    {
        abort_unless($update->order_id === $order->id && $update->status === null, 404);

        $update->delete();

        return back();
    }
}
