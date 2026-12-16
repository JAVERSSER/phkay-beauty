<?php

namespace App\Actions\Auth;

use App\Enums\LoginProvider;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\User as ProviderUser;

/** Finds the account behind a Telegram or Google login, or makes a new one. */
class FindOrCreateCustomer
{
    public function handle(LoginProvider $provider, ProviderUser $login): User
    {
        $column = $provider->column();
        $id = (string) $login->getId();

        if ($user = User::query()->where($column, $id)->first()) {
            return $user;
        }

        $email = $this->verifiedEmail($login);
        $owner = $email === null ? null : User::query()->where('email', $email)->first();

        // Only join accounts when both sides proved the email. Otherwise somebody could
        // type another person's email in their profile and wait for them to log in.
        if ($owner?->email_verified_at !== null && $owner->getAttribute($column) === null) {
            $owner->forceFill([$column => $id])->save();

            return $owner;
        }

        $user = new User;
        $user->forceFill([
            $column => $id,
            'name' => Str::limit($login->getName() ?: $login->getNickname() ?: __('Customer'), 250, ''),
            'email' => $owner === null ? $email : null,
            'email_verified_at' => $owner === null && $email !== null ? now() : null,
        ])->save();

        return $user;
    }

    private function verifiedEmail(ProviderUser $login): ?string
    {
        $details = $login instanceof AbstractUser ? $login->getRaw() : [];
        $verified = filter_var($details['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $verified && filled($login->getEmail()) ? Str::lower($login->getEmail()) : null;
    }
}
