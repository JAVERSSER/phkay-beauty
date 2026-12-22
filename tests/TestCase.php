<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Otherwise the tests use the Vite server while "composer dev" runs, and fail.
        config(['inertia.ssr.enabled' => false]);
    }

    /**
     * The admin and the shop have separate logins. Admins act on the admin login
     * and customers on the shop's, unless a test names the guard.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $guard ??= $user instanceof User && $user->is_admin ? 'admin' : 'web';

        return parent::actingAs($user, $guard);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
