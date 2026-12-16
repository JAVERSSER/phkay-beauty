<?php

namespace App\Services\Telegram;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User;
use UnexpectedValueException;

/**
 * Log in with Telegram, over OpenID Connect.
 *
 * @see https://core.telegram.org/bots/telegram-login
 */
class TelegramProvider extends AbstractProvider
{
    private const ISSUER = 'https://oauth.telegram.org';

    protected $scopeSeparator = ' ';

    /** @var list<string> */
    protected $scopes = ['openid', 'profile', 'phone'];

    protected $usesPKCE = true;

    protected function getAuthUrl($state): string
    {
        return $this->buildAuthUrlFromBase(self::ISSUER.'/auth', $state);
    }

    protected function getTokenUrl(): string
    {
        return self::ISSUER.'/token';
    }

    /** @return array<string, string> */
    protected function getTokenHeaders($code): array
    {
        return [
            ...parent::getTokenHeaders($code),
            'Authorization' => 'Basic '.base64_encode("{$this->clientId}:{$this->clientSecret}"),
        ];
    }

    /** @return array<string, mixed> */
    protected function getTokenFields($code): array
    {
        // The secret is in the header instead.
        return array_diff_key(parent::getTokenFields($code), ['client_secret' => true]);
    }

    /** Telegram has no user endpoint: everything is in the signed ID token. */
    public function user(): User
    {
        if ($this->user) {
            return $this->user;
        }

        if ($this->hasInvalidState()) {
            throw new InvalidStateException;
        }

        $response = $this->getAccessTokenResponse($this->getCode());

        return $this->userInstance($response, $this->getUserByToken($response['id_token'] ?? ''));
    }

    /** @return array<string, mixed> */
    protected function getUserByToken($token): array
    {
        $keys = json_decode((string) $this->getHttpClient()->get(self::ISSUER.'/.well-known/jwks.json')->getBody(), true);

        // This server's clock may be slightly behind Telegram's.
        JWT::$leeway = 60;

        // Checks the signature and that the token has not expired.
        $claims = (array) JWT::decode($token, JWK::parseKeySet($keys, 'RS256'));

        if (($claims['iss'] ?? null) !== self::ISSUER
            || ! in_array((string) $this->clientId, array_map(strval(...), (array) ($claims['aud'] ?? [])), true)
            || ! isset($claims['exp'])
            || blank($claims['sub'] ?? null)) {
            throw new UnexpectedValueException('The Telegram ID token is not meant for this shop.');
        }

        return $claims;
    }

    /**
     * Like +85512345678. Null when they chose not to share it.
     *
     * @param  array<string, mixed>  $user
     */
    private function phone(array $user): ?string
    {
        $digits = preg_replace('/\D/', '', (string) ($user['phone_number'] ?? ''));

        return ($user['phone_number_verified'] ?? true) && preg_match('/^\d{8,15}$/', (string) $digits) === 1 ? "+{$digits}" : null;
    }

    /** @param  array<string, mixed>  $user */
    protected function mapUserToObject(array $user): User
    {
        return (new User)->setRaw($user)->map([
            'id' => (string) $user['sub'],
            'nickname' => $user['preferred_username'] ?? null,
            'name' => $user['name'] ?? null,
            'email' => null,
            'avatar' => $user['picture'] ?? null,
            'phone' => $this->phone($user),
            // What bots call this person. It is not the same as sub.
            'telegram_user_id' => isset($user['id']) ? (string) $user['id'] : null,
        ]);
    }
}
