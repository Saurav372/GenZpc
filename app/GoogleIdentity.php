<?php

namespace App;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

final class GoogleIdentity implements IdentityGateway
{
    public function __construct(private readonly string $clientId) {}

    public function verifiedSubject(string $credential, string $nonce): ?string
    {
        if ($nonce === '' || strlen($credential) > 8192 || substr_count($credential, '.') !== 2) {
            return null;
        }
        try {
            $keys = Cache::remember('google:openid:signing-keys:v1', 300, static function (): ?array {
                $r = Http::acceptJson()->withoutRedirecting()->timeout(3)->get('https://www.googleapis.com/oauth2/v3/certs');
                if (! $r->ok() || ! is_array($r->json('keys'))) {
                    return null;
                }
                $keys = array_filter($r->json('keys'), static fn ($k) => is_array($k) && ($k['alg'] ?? null) === 'RS256' && ($k['kty'] ?? null) === 'RSA' && ($k['use'] ?? null) === 'sig');

                return $keys ? ['keys' => array_values($keys)] : null;
            });
            if (! $keys) {
                return null;
            }
            $c = JWT::decode($credential, JWK::parseKeySet($keys));
            if (! in_array($c->iss ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
                || ($c->aud ?? null) !== $this->clientId || ($c->azp ?? $this->clientId) !== $this->clientId
                || ($c->nonce ?? null) !== $nonce || ($c->email_verified ?? null) !== true
                || ! is_string($c->email ?? null) || ! filter_var($c->email, FILTER_VALIDATE_EMAIL)
                || ! is_int($c->exp ?? null) || $c->exp <= time() || ! is_int($c->iat ?? null) || $c->iat > time()
                || ! is_string($c->sub ?? null) || trim($c->sub) === '' || strlen($c->sub) > 255) {
                return null;
            }

            return $c->sub;
        } catch (Throwable) {
            return null;
        }
    }
}
