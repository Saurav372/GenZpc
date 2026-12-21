<?php

namespace App;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Throwable;

final class CloudflareAccessVerifier
{
    public function verify(string $token, string $issuer, string $audience): ?object
    {
        if (! preg_match('/^https:\/\/[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.cloudflareaccess\.com$/D', $issuer) || $audience === '' || $token === '' || strlen($token) > 16384) {
            return null;
        }
        try {
            $response = Http::acceptJson()->withoutRedirecting()->timeout(3)->get($issuer.'/cdn-cgi/access/certs');
            if (! $response->successful()) {
                return null;
            }
            $data = $response->json();
            if (! is_array($data) || ! isset($data['keys']) || ! is_array($data['keys']) || $data['keys'] === []) {
                return null;
            }
            $ids = [];
            foreach ($data['keys'] as $key) {
                if (! is_array($key) || ($key['kty'] ?? null) !== 'RSA' || ($key['alg'] ?? null) !== 'RS256' || ($key['use'] ?? null) !== 'sig' || ! is_string($key['kid'] ?? null) || $key['kid'] === '' || ! is_string($key['n'] ?? null) || ! is_string($key['e'] ?? null) || isset($ids[$key['kid']])) {
                    return null;
                }
                $ids[$key['kid']] = true;
            }
            $claims = JWT::decode($token, JWK::parseKeySet(['keys' => $data['keys']]));
            $aud = $claims->aud ?? null;
            if (($claims->iss ?? null) !== $issuer || ! is_int($claims->exp ?? null) || $claims->exp <= time() || (isset($claims->nbf) && (! is_int($claims->nbf) || $claims->nbf > time())) || (isset($claims->iat) && (! is_int($claims->iat) || $claims->iat > time())) || ! ((is_string($aud) && hash_equals($audience, $aud)) || (is_array($aud) && in_array($audience, $aud, true)))) {
                return null;
            }

            return $claims;
        } catch (Throwable $e) {
            return null;
        }
    }
}
