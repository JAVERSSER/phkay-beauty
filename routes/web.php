<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutLocationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PhoneLoginController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoutineController;
use App\Http\Controllers\SettlePaymentsController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\TelegramBotLoginController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', HomeController::class)->name('home');
Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('routine', RoutineController::class)->name('routine');
// Not under products/, where these would be read as a product.
Route::get('search', [ProductController::class, 'search'])->name('products.search');
Route::get('product-count', [ProductController::class, 'count'])->name('products.count');
Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');

// block() makes requests from one visitor wait for each other, so a double
// click cannot lose a cart change or place the same order twice.
Route::get('cart', [CartController::class, 'index'])->name('cart.index')->block();
Route::post('cart', [CartController::class, 'store'])->name('cart.store')->block();
Route::patch('cart/{variant}', [CartController::class, 'update'])->name('cart.update')->block();
Route::delete('cart/{variant}', [CartController::class, 'destroy'])->name('cart.destroy')->whereNumber('variant')->block();

// The login page itself comes from Fortify. New customers get an account here too.
Route::middleware(['guest', 'throttle:20,1'])->prefix('auth/{provider}')->name('social-login.')->group(function () {
    Route::get('redirect', [SocialLoginController::class, 'redirect'])->name('redirect');
    Route::get('callback', [SocialLoginController::class, 'callback'])->name('callback');
});

// The controller limits how many messages are sent.
Route::middleware('guest')->prefix('login/phone')->name('phone-login.')->group(function () {
    Route::post('/', [PhoneLoginController::class, 'store'])->name('store');
    Route::get('code', [PhoneLoginController::class, 'code'])->name('code');
    Route::post('code', [PhoneLoginController::class, 'verify'])->middleware('throttle:20,1')->name('verify');
});

// Phones log in with Telegram here, starting at social-login.redirect.
Route::middleware('guest')->prefix('login/telegram')->name('telegram-login.')->group(function () {
    Route::get('/', [TelegramBotLoginController::class, 'code'])->name('code');
    Route::post('/', [TelegramBotLoginController::class, 'verify'])->middleware('throttle:20,1')->name('verify');
});

// Called by Telegram's server, which has no session or CSRF token.
Route::post('telegram/webhook', TelegramWebhookController::class)->withoutMiddleware('web')->name('telegram.webhook');

Route::middleware('auth')->group(function () {
    Route::post('checkout/location', CheckoutLocationController::class)->middleware('throttle:10,1')->name('checkout.location');
    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create')->block();
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store')->block();
    Route::post('products/{product}/reviews', [ReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:10,1')->name('orders.cancel');
    Route::post('orders/{order}/again', [OrderController::class, 'again'])->name('orders.again')->block();
    Route::post('orders/{order}/payment', [PaymentController::class, 'store'])->middleware('throttle:10,1')->name('orders.payment');
});

// Called by PayWay's server, which has no session or CSRF token.
Route::post('payway/callback', [PaymentController::class, 'callback'])->withoutMiddleware('web')->middleware('throttle:60,1')->name('payway.callback');

// Called every minute from outside on hosts without a scheduler, like Vercel.
Route::post('cron/payments', SettlePaymentsController::class)->withoutMiddleware('web')->middleware('throttle:60,1')->name('cron.payments');

Route::middleware('signed')->group(function () {
    Route::get('payway/simulator/{payment:tran_id}', [PaymentController::class, 'simulator'])->name('payway.simulator');
    Route::post('payway/simulator/{payment:tran_id}', [PaymentController::class, 'simulate']);
});

Route::inertia('terms', 'shop/legal', ['page' => 'terms'])->name('terms');
Route::inertia('privacy', 'shop/legal', ['page' => 'privacy'])->name('privacy');

// Login sends people here: admins go on to the admin pages, customers to their orders.
Route::get('dashboard', fn (Request $request) => to_route($request->user()->can('admin') ? 'admin.home' : 'orders.index'))
    ->middleware('auth')->name('dashboard');

// The shop does not link to this page: customers log in with Telegram, Google or their phone.
Route::get('admin/login', fn (Request $request) => Inertia::render('auth/login', [
    'status' => $request->session()->get('status'),
]))->middleware('guest')->name('admin.login');

Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('home');
    Route::resource('expenses', Admin\ExpenseController::class)->only(['index', 'store', 'destroy']);
    Route::resource('orders', Admin\OrderController::class)->only(['index', 'show', 'update']);
    Route::patch('orders/{order}/tracking', Admin\OrderTrackingController::class)->name('orders.tracking');
    Route::resource('reviews', Admin\ReviewController::class)->only(['index', 'destroy']);
    Route::resource('products', Admin\ProductController::class)->except(['show', 'destroy']);
    Route::resource('users', Admin\UserController::class)->only(['index', 'create', 'store', 'destroy']);
    Route::patch('users/{user}/block', Admin\UserBlockController::class)->name('users.block');
});

require __DIR__.'/settings.php';
