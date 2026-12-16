<?php

namespace App\Http\Controllers;

use App\Services\Geocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutLocationController extends Controller
{
    public function __invoke(Request $request, Geocoder $geocoder): JsonResponse
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return response()->json(
            $geocoder->locate($request->float('latitude'), $request->float('longitude')) ?? ['address' => '', 'city' => ''],
        );
    }
}
