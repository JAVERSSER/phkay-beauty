<?php

namespace App\Http\Controllers;

use App\Enums\RoutineStep;
use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class RoutineController extends Controller
{
    private const PER_STEP = 12;

    /** Products in the order in which customers use them. */
    public function __invoke(): Response
    {
        return Inertia::render('shop/routine', [
            'steps' => array_map(fn (RoutineStep $step): array => [
                'step' => $step->value,
                'products' => ProductCardResource::collection(
                    Product::query()->forCards()->where('routine_step', $step)->latest()->latest('id')->limit(self::PER_STEP)->get(),
                )->resolve(),
            ], RoutineStep::cases()),
        ]);
    }
}
