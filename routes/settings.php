<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Settings\LanguageController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\ProfilePhotoController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

// The admin and the shop each have their own login (see UseAdminSession), so
// each has its own copy of these pages: /settings/profile is the customer's
// account and /admin/settings/profile the admin's.
$accountPages = function (string $verificationNotice): void {
    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])
        ->middleware("verified:{$verificationNotice}")
        ->name('profile.destroy');
    Route::post('settings/photo', [ProfilePhotoController::class, 'store'])->middleware('throttle:10,1')->name('profile-photo.store');
    Route::delete('settings/photo', [ProfilePhotoController::class, 'destroy'])->name('profile-photo.destroy');
    Route::put('settings/language', [LanguageController::class, 'update'])->name('language.update');

    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
};

Route::redirect('settings', '/settings/profile');
Route::redirect('admin/settings', '/admin/settings/profile');

Route::middleware('auth')->group(function () use ($accountPages) {
    $accountPages('verification.notice');

    // Customers edit their details on a page of its own.
    Route::get('settings/profile/details', [ProfileController::class, 'editDetails'])->name('profile.details');
});

Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () use ($accountPages) {
    $accountPages('admin.verification.notice');

    // Only admins have a password, two-factor login and passkeys.
    Route::middleware('verified:admin.verification.notice')->group(function () {
        Route::get('settings/security', [SecurityController::class, 'edit'])
            ->middleware(RequirePassword::class)
            ->name('security.edit');

        Route::put('settings/password', [SecurityController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('user-password.update');
    });
});

// The link in the email, the same for both sides.
Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('admin.security.edit'),
        'manage' => route('admin.security.edit'),
    ]);
})->name('well-known.passkeys');
