<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');

// block() makes requests from one visitor wait for each other, so a double
// click cannot lose a cart change or place the same order twice.
Route::get('cart', [CartController::class, 'index'])->name('cart.index')->block();
Route::post('cart', [CartController::class, 'store'])->name('cart.store')->block();
Route::patch('cart/{variant}', [CartController::class, 'update'])->name('cart.update')->block();
Route::delete('cart/{variant}', [CartController::class, 'destroy'])->name('cart.destroy')->whereNumber('variant')->block();

Route::middleware('auth')->group(function () {
    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create')->block();
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store')->block();
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
