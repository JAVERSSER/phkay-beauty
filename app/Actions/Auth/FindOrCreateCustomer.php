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
        $ids = $this->ids($provider, $login);
        $phone = $login instanceof AbstractUser ? ($login->attributes['phone'] ?? null) : null;

        foreach ($ids as $column => $id) {
            if ($user = User::query()->where($column, $id)->first()) {
                $this->saveIds($user, $ids);
                $this->savePhone($user, $phone);

                return $user;
            }
        }

        // The same phone already logged in with a code, so both sides proved it.
        $samePhone = $phone === null ? null : User::query()->where('phone', $phone)->where('is_admin', false)->first();

        if ($samePhone !== null && $this->hasNone($samePhone, $ids)) {
            $samePhone->forceFill([
                ...$ids,
                // The number only stood in for a name.
                'name' => $samePhone->name === $phone ? $this->name($login) : $samePhone->name,
            ])->save();

            return $samePhone;
        }

        $email = $this->verifiedEmail($login);
        $owner = $email === null ? null : User::query()->where('email', $email)->first();

        // Only join accounts when both sides proved the email. Otherwise somebody could
        // type another person's email in their profile and wait for them to log in.
        if ($owner?->email_verified_at !== null && $this->hasNone($owner, $ids)) {
            $owner->forceFill($ids)->save();
            $this->savePhone($owner, $phone);

            return $owner;
        }

        $user = new User;
        $user->forceFill([
            ...$ids,
            'name' => $this->name($login),
            'email' => $owner === null ? $email : null,
            'email_verified_at' => $owner === null && $email !== null ? now() : null,
        ])->save();
        $this->savePhone($user, $phone);

        return $user;
    }

    /**
     * Telegram has two ids for one person: one for web logins and one for bots. A web login
     * tells us both, our bot only the second.
     *
     * @return array<string, string>
     */
    private function ids(LoginProvider $provider, ProviderUser $login): array
    {
        return array_filter([
            $provider->column() => (string) $login->getId(),
            'telegram_user_id' => $provider === LoginProvider::Telegram && $login instanceof AbstractUser
                ? (string) ($login->attributes['telegram_user_id'] ?? '')
                : '',
        ], filled(...));
    }

    /** @param  array<string, string>  $ids */
    private function hasNone(User $user, array $ids): bool
    {
        return array_all($ids, fn (string $id, string $column): bool => $user->getAttribute($column) === null);
    }

    /**
     * Add the id we did not know yet, so both ways to log in open this account.
     *
     * @param  array<string, string>  $ids
     */
    private function saveIds(User $user, array $ids): void
    {
        foreach ($ids as $column => $id) {
            if ($user->getAttribute($column) === null && User::query()->where($column, $id)->doesntExist()) {
                $user->forceFill([$column => $id])->save();
            }
        }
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
