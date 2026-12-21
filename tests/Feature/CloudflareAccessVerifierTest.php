<?php

namespace Tests\Feature;

use App\CloudflareAccessVerifier;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudflareAccessVerifierTest extends TestCase
{
    public function test_access_assertions_are_checked_and_fail_closed(): void
    {
        $issuer = 'https://example.cloudflareaccess.com';
        $audience = 'test-aud';
        $private = openssl_pkey_new(['private_key_bits' => 2048, 'config' => __DIR__.'/../Fixtures/openssl.cnf']);
        $this->assertNotFalse($private);
        openssl_pkey_export($private, $pem, null, ['config' => __DIR__.'/../Fixtures/openssl.cnf']);
        $rsa = openssl_pkey_get_details($private)['rsa'];
        $key = ['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'kid1', 'n' => JWT::urlsafeB64Encode($rsa['n']), 'e' => JWT::urlsafeB64Encode($rsa['e'])];
        $body = ['keys' => [$key]];
        $status = 200;
        Http::fake(function () use (&$body, &$status) {
            return Http::response($body, $status);
        });
        $verifier = new CloudflareAccessVerifier;
        $claims = ['iss' => $issuer, 'aud' => [$audience], 'exp' => time() + 300, 'nbf' => time() - 1, 'iat' => time() - 1, 'sub' => 'staff'];
        $token = JWT::encode($claims, $pem, 'RS256', 'kid1');
        $this->assertSame('staff', $verifier->verify($token, $issuer, $audience)->sub);
        Http::assertSent(fn ($request) => $request->url() === $issuer.'/cdn-cgi/access/certs');
        foreach ([['iss' => 'https://other.cloudflareaccess.com'], ['aud' => ['wrong']], ['exp' => time() - 5], ['nbf' => time() + 300], ['iat' => time() + 300]] as $changed) {
            $bad = JWT::encode(array_replace($claims, $changed), $pem, 'RS256', 'kid1');
            $this->assertNull($verifier->verify($bad, $issuer, $audience));
        } $missing = $claims;
        unset($missing['exp']);
        $this->assertNull($verifier->verify(JWT::encode($missing, $pem, 'RS256', 'kid1'), $issuer, $audience));
        $this->assertNull($verifier->verify(JWT::encode($claims, $pem, 'RS256', 'unknown'), $issuer, $audience));
        $this->assertNull($verifier->verify(JWT::encode($claims, '0123456789abcdef0123456789abcdef', 'HS256', 'kid1'), $issuer, $audience));
        $other = openssl_pkey_new(['private_key_bits' => 2048, 'config' => __DIR__.'/../Fixtures/openssl.cnf']);
        openssl_pkey_export($other, $otherPem, null, ['config' => __DIR__.'/../Fixtures/openssl.cnf']);
        $this->assertNull($verifier->verify(JWT::encode($claims, $otherPem, 'RS256', 'kid1'), $issuer, $audience));
        $this->assertNull($verifier->verify($token, 'https://example.cloudflareaccess.com.evil.test', $audience));
        $this->assertNull($verifier->verify($token, $issuer, ''));
        $body = ['keys' => [$key, $key]];
        $this->assertNull($verifier->verify($token, $issuer, $audience));
        $body = ['keys' => []];
        $this->assertNull($verifier->verify($token, $issuer, $audience));
        $body = ['keys' => [$key]];
        $status = 503;
        $this->assertNull($verifier->verify($token, $issuer, $audience));
    }
}
