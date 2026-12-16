<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\Locale;
use App\Services\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $telegram_id
 * @property string|null $telegram_user_id
 * @property string|null $google_id
 * @property string|null $avatar
 * @property string|null $telegram_username
 * @property Gender|null $gender
 * @property Carbon|null $birthday
 * @property string|null $nationality
 * @property string|null $address
 * @property string|null $city
 * @property array<int, int>|null $cart
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property bool $is_admin
 * @property Carbon|null $blocked_at
 * @property Locale $locale
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'address', 'city', 'password', 'locale', 'gender', 'birthday', 'nationality', 'telegram_username'])]
#[Hidden(['cart', 'password', 'telegram_id', 'telegram_user_id', 'google_id', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @var array<string, mixed> */
    protected $attributes = ['is_admin' => false, 'locale' => 'en'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'blocked_at' => 'datetime',
            'cart' => 'array',
            'gender' => Gender::class,
            'birthday' => 'date:Y-m-d',
            'locale' => Locale::class,
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (User $user): void {
            if (($photo = $user->uploadedPhoto()) !== null) {
                Storage::disk('public')->delete($photo);
            }
        });
    }

    /**
     * The address of the picture. Saved is either a link from Google or Telegram,
     * or the path of a photo they uploaded.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => ($photo = $this->uploadedPhoto()) !== null
            ? config()->string('filesystems.photos_url').'/'.$photo
            : ($this->attributes['avatar'] ?? null));
    }

    /** The path of their own photo on the public disk. */
    public function uploadedPhoto(): ?string
    {
        $avatar = $this->attributes['avatar'] ?? null;

        return is_string($avatar) && str_starts_with($avatar, 'avatars/') ? $avatar : null;
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * By name, email, phone or Telegram username.
     *
     * @param  Builder<User>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        // Treat % and _ as normal characters, like the product search.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function (Builder $query) use ($term, $like): void {
            $query->whereRaw("lower(name) like lower(?) escape '!'", [$like])
                ->orWhereRaw("lower(email) like lower(?) escape '!'", [$like])
                ->orWhereRaw("lower(telegram_username) like lower(?) escape '!'", [$like])
                ->orWhereRaw("phone like ? escape '!'", [$like]);

            // Phones are saved as +855..., but people type 012 345 678.
            if (($phone = PhoneNumber::normalize($term)) !== null) {
                $query->orWhere('phone', $phone);
            }
        });
    }

    /** Customers who log in with Telegram have no email, so there is nothing to verify. */
    public function hasVerifiedEmail(): bool
    {
        return $this->email === null || parent::hasVerifiedEmail();
    }
}
