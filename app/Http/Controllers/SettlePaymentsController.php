<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SettlePaymentsController extends Controller
{
    /** Does the work of the scheduler: finds finished payments and cancels expired orders. */
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.cron.secret');

        abort_unless($secret !== '' && hash_equals($secret, (string) $request->bearerToken()), 404);

        Artisan::call('payments:settle');

        return response()->json(['status' => 'ok']);
    }
}
