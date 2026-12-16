<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductCardResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        if (config('shop.admin_site') || $request->getHost() === config('shop.admin_host')) {
            return to_route('admin.home');
        }

        return Inertia::render('shop/home', [
            'categories' => Category::query()
                ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('position')
                ->get(['id', 'name', 'slug', 'description']),
            'hasRoutine' => Product::query()->where('is_active', true)->whereNotNull('routine_step')->exists(),
            'newest' => ProductCardResource::collection(
                Product::query()->forCards()->latest()->latest('id')->limit(8)->get(),
            )->resolve(),
        ]);
    }
}
