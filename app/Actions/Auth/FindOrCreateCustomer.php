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
        $user = $this->findOrCreate($provider, $login);
        $this->savePicture($user, $login->getAvatar());

        // Only the first time, because they can change it in their profile.
        if ($provider === LoginProvider::Telegram && $user->telegram_username === null && filled($login->getNickname())) {
            $user->update(['telegram_username' => Str::limit($login->getNickname(), 32, '')]);
        }

        return $user;
    }

    private function findOrCreate(LoginProvider $provider, ProviderUser $login): User
    {
        $column = $provider->column();
        $id = (string) $login->getId();

        $phone = $login instanceof AbstractUser ? ($login->attributes['phone'] ?? null) : null;

        if ($user = User::query()->where($column, $id)->first()) {
            $this->savePhone($user, $phone);

            return $user;
        }

        // The same phone already logged in with a code, so both sides proved it.
        $samePhone = $phone === null ? null : User::query()->where('phone', $phone)->where('is_admin', false)->first();

        if ($samePhone !== null && $samePhone->getAttribute($column) === null) {
            $samePhone->forceFill([
                $column => $id,
                // The number only stood in for a name.
                'name' => $samePhone->name === $phone ? $this->name($login) : $samePhone->name,
            ])->save();

            return $samePhone;
        }

        $email = $this->verifiedEmail($login);
        $owner = $email === null ? null : User::query()->where('email', $email)->first();

        // Only join accounts when both sides proved the email. Otherwise somebody could
        // type another person's email in their profile and wait for them to log in.
        if ($owner?->email_verified_at !== null && $owner->getAttribute($column) === null) {
            $owner->forceFill([$column => $id])->save();
            $this->savePhone($owner, $phone);

            return $owner;
        }

        $user = new User;
        $user->forceFill([
            $column => $id,
            'name' => $this->name($login),
            'email' => $owner === null ? $email : null,
            'email_verified_at' => $owner === null && $email !== null ? now() : null,
        ])->save();
        $this->savePhone($user, $phone);

        return $user;
    }

    /** Never for admins, because a saved phone can log in with a code. */
    private function savePhone(User $user, ?string $phone): void
    {
        if ($phone !== null && $user->phone === null && ! $user->is_admin
            && User::query()->where('phone', $phone)->doesntExist()) {
            $user->update(['phone' => $phone]);
        }
    }

    /**
     * At every login, because the address changes when they choose another picture.
     * A photo they uploaded here stays.
     */
    private function savePicture(User $user, ?string $url): void
    {
        if ($user->uploadedPhoto() === null && $url !== null && Str::isUrl($url, ['https']) && strlen($url) <= 2000) {
            $user->forceFill(['avatar' => $url])->save();
        }
    }

    private function name(ProviderUser $login): string
    {
        return Str::limit($login->getName() ?: $login->getNickname() ?: __('Customer'), 250, '');
    }

    private function verifiedEmail(ProviderUser $login): ?string
    {
        $details = $login instanceof AbstractUser ? $login->getRaw() : [];
        $verified = filter_var($details['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $verified && filled($login->getEmail()) ? Str::lower($login->getEmail()) : null;
    }
}
