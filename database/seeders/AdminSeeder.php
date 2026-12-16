<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The admin for trying the shop: log in at /admin/login with "admin" and "admin".
 * Safe to run again: it updates the same account. Do not run it on the live shop.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrNew(['email' => 'admin@example.com']);

        $admin->forceFill([
            'name' => $admin->name ?? 'Shop Admin',
            'username' => 'admin',
            'password' => 'admin',
            'is_admin' => true,
            'blocked_at' => null,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
