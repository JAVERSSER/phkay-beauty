<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Middleware\UseAdminSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ProfilePhotoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $this->save($request, (string) $request->file('photo')->store('avatars', 'public'));

        return to_route(UseAdminSession::route($request, 'profile.edit'));
    }

    /** The picture from Google or Telegram comes back at the next login. */
    public function destroy(Request $request): RedirectResponse
    {
        // Only their own upload, not a picture from Google or Telegram.
        if ($request->user()->uploadedPhoto() !== null) {
            $this->save($request, null);
        }

        return to_route(UseAdminSession::route($request, 'profile.edit'));
    }

    private function save(Request $request, ?string $path): void
    {
        $user = $request->user();
        $old = $user->uploadedPhoto();

        $user->forceFill(['avatar' => $path])->save();

        if ($old !== null) {
            Storage::disk('public')->delete($old);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);
    }
}
