<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Block a user, or let them in again. LogOutBlockedUsers keeps them out. */
class UserBlockController extends Controller
{
    public function __invoke(Request $request, User $user): RedirectResponse
    {
        $request->validate(['blocked' => ['required', 'boolean']]);
        $blocked = $request->boolean('blocked');

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot block your own account.']);
        }

        $user->forceFill(['blocked_at' => $blocked ? now() : null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $blocked ? "{$user->name} is blocked." : "{$user->name} can log in again."]);

        return back();
    }
}
