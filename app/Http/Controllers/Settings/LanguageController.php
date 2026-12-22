<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Http\Middleware\UseAdminSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LanguageController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::enum(Locale::class)]]);

        $request->user()?->update($data);

        // Already use the new language for the message below.
        app()->setLocale($data['locale']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Language updated.')]);

        return to_route(UseAdminSession::route($request, 'profile.edit'));
    }
}
