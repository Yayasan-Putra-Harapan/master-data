<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use UnexpectedValueException;

class SsoClient
{
    private const JWKS_CACHE_KEY = 'sso:jwks';

    public function isEnabled(): bool
    {
        return (bool) config('services.sso.enabled', false);
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.sso.base_url'), '/');
    }

    public function internalUrl(): string
    {
        return rtrim((string) (config('services.sso.internal_url') ?: config('services.sso.base_url')), '/');
    }

    public function clientId(): string
    {
        return (string) config('services.sso.client_id');
    }

    public function redirectUri(): string
    {
        return (string) (config('services.sso.redirect') ?: url('/auth/callback'));
    }

    public function authorizationUrl(string $state, string $nonce): string
    {
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'scope' => 'openid profile email mdm',
            'state' => $state,
            'nonce' => $nonce,
        ]);

        return $this->baseUrl().'/oauth/authorize?'.$query;
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeCode(string $code): array
    {
        $response = Http::baseUrl($this->internalUrl())
            ->asForm()
            ->acceptJson()
            ->timeout(10)
            ->post('/oauth/token', [
                'grant_type' => 'authorization_code',
                'client_id' => $this->clientId(),
                'client_secret' => (string) config('services.sso.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'code' => $code,
            ])
            ->throw()
            ->json();

        if (! is_array($response) || empty($response['id_token'])) {
            throw new RuntimeException('Respons token SSO tidak menyertakan id_token.');
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyIdToken(string $idToken, string $expectedNonce): array
    {
        try {
            $claims = $this->decodeIdToken($idToken, refreshJwks: false);
        } catch (SignatureInvalidException|UnexpectedValueException) {
            // Refresh JWKS once in case the SSO keypair was rotated.
            $claims = $this->decodeIdToken($idToken, refreshJwks: true);
        }

        $issuer = rtrim((string) ($claims['iss'] ?? ''), '/');
        if ($issuer === '' || ! hash_equals($this->baseUrl(), $issuer)) {
            throw new RuntimeException('Issuer ID token SSO tidak valid.');
        }

        $aud = $claims['aud'] ?? null;
        $audValid = is_array($aud)
            ? in_array($this->clientId(), $aud, true)
            : is_string($aud) && hash_equals($this->clientId(), $aud);

        if (! $audValid) {
            throw new RuntimeException('Audience ID token SSO tidak sesuai.');
        }

        $nonce = $claims['nonce'] ?? null;
        if (! is_string($nonce) || ! hash_equals($expectedNonce, $nonce)) {
            throw new RuntimeException('Nonce ID token SSO tidak cocok.');
        }

        if (empty($claims['sub'])) {
            throw new RuntimeException('Subjek ID token SSO tidak ditemukan.');
        }

        return $claims;
    }

    public function logoutUrl(?string $postLogoutRedirectUri = null, ?string $idTokenHint = null): string
    {
        $params = array_filter([
            'id_token_hint' => $idTokenHint,
            'client_id' => $this->clientId() ?: null,
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
        ], fn ($value) => is_string($value) && $value !== '');

        $query = $params !== [] ? '?'.http_build_query($params) : '';

        return $this->baseUrl().'/oauth/logout'.$query;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeIdToken(string $idToken, bool $refreshJwks): array
    {
        $segments = explode('.', $idToken);
        if (count($segments) !== 3) {
            throw new UnexpectedValueException('Format ID token tidak valid.');
        }

        $header = json_decode((string) JWT::urlsafeB64Decode($segments[0]), true);
        if (! is_array($header) || ($header['alg'] ?? null) !== 'RS256') {
            throw new UnexpectedValueException('Algoritma ID token harus RS256.');
        }

        $keys = $this->jwksKeys($refreshJwks);
        $key = $this->resolveSigningKey($keys, $header['kid'] ?? null);

        return (array) JWT::decode($idToken, $key);
    }

    /**
     * @return array<string, Key>
     */
    protected function jwksKeys(bool $refresh): array
    {
        if ($refresh) {
            Cache::forget(self::JWKS_CACHE_KEY);
        }

        $jwks = Cache::remember(self::JWKS_CACHE_KEY, 3600, function (): array {
            $payload = Http::baseUrl($this->internalUrl())
                ->acceptJson()
                ->timeout(10)
                ->get('/.well-known/jwks.json')
                ->throw()
                ->json();

            if (! is_array($payload)) {
                throw new RuntimeException('Respons JWKS SSO tidak valid.');
            }

            return $payload;
        });

        return JWK::parseKeySet($jwks, 'RS256');
    }

    /**
     * @param  array<string, Key>  $keys
     */
    protected function resolveSigningKey(array $keys, mixed $kid): Key
    {
        if (is_string($kid) && $kid !== '') {
            if (! isset($keys[$kid])) {
                throw new UnexpectedValueException('Kunci JWKS untuk kid tersebut tidak ditemukan.');
            }

            return $keys[$kid];
        }

        $first = reset($keys);
        if (! $first instanceof Key) {
            throw new UnexpectedValueException('JWKS tidak memiliki kunci yang dapat digunakan.');
        }

        return $first;
    }
}
