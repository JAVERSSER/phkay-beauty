<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $value = $request->query('q');
        $q = is_string($value) ? Str::limit(trim($value), 100, '') : '';
        $value = $request->query('type');
        $type = in_array($value, ['admins', 'customers', 'blocked'], true) ? $value : null;

        $users = User::query()
            ->when($type === 'blocked', fn ($query) => $query->whereNotNull('blocked_at'))
            ->when($type === 'admins' || $type === 'customers', fn ($query) => $query->where('is_admin', $type === 'admins'))
            ->when($q !== '', fn ($query) => $query->search($q))
            ->withCount('orders')
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'users' => $this->page($users, fn (User $user): array => [
                ...$user->only(['id', 'name', 'email', 'phone', 'telegram_username', 'is_admin', 'created_at']),
                'blocked' => $user->blocked_at !== null,
                'orders' => (int) $user->getAttribute('orders_count'),
            ]),
            'q' => $q,
            'type' => $type,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/create');
    }

    /**
     * Admins get their own account. Customers are never turned into admins, because
     * a customer can log in with only a code sent to their phone.
     */
    public function store(AdminUserRequest $request): RedirectResponse
    {
        // The email stays unverified: a typing mistake must not let its owner in with Google.
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->forceFill(['is_admin' => true])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} is now an admin."]);

        return to_route('admin.users.index', ['type' => 'admins']);
    }

    /** Their orders stay. Their reviews are deleted too. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        // This also means that there is always an admin left.
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot delete your own account here.']);
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'The account was deleted.']);

        return back();
    }
}
