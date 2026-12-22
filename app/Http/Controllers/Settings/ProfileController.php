<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Middleware\UseAdminSession;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'status' => $request->session()->get('status'),
            'hasPhoto' => $request->user()->uploadedPhoto() !== null,
        ]);
    }

    /**
     * Show the page where customers edit their details.
     */
    public function editDetails(Request $request): Response
    {
        return Inertia::render('settings/edit-profile', [
            'hasPhoto' => $request->user()->uploadedPhoto() !== null,
            'genders' => array_column(Gender::cases(), 'value'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route(UseAdminSession::route($request, 'profile.edit'));
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return UseAdminSession::isAdminArea($request) ? to_route('admin.login') : redirect('/');
    }
}
