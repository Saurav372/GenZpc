<?php

namespace Tests\Feature;

use App\DeliveryFailure;
use App\GoogleIdentity;
use App\WhatsAppGateway;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProviderAdaptersTest extends TestCase
{
    public function test_google_validates_signed_claims_and_only_returns_subject(): void
    {
        $options = ['private_key_bits' => 2048, 'config' => __DIR__.'/../Fixtures/openssl.cnf'];
        $private = openssl_pkey_new($options);
        openssl_pkey_export($private, $pem, null, $options);
        $rsa = openssl_pkey_get_details($private)['rsa'];
        $key = ['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'sample', 'n' => JWT::urlsafeB64Encode($rsa['n']), 'e' => JWT::urlsafeB64Encode($rsa['e'])];
        Http::preventStrayRequests();
        Http::fake(['https://www.googleapis.com/oauth2/v3/certs' => Http::response(['keys' => [$key]])]);
        $claims = ['iss' => 'https://accounts.google.com', 'aud' => 'test', 'exp' => time() + 60, 'iat' => time() - 1, 'sub' => 'user-id', 'email' => 'user@example.test', 'email_verified' => true, 'nonce' => 'unique'];
        $provider = new GoogleIdentity('test');
        $token = fn (array $patch) => JWT::encode($patch + $claims, $pem, 'RS256', 'sample');
        $this->assertSame('user-id', $provider->verifiedSubject($token([]), 'unique'));
        foreach (['email_verified' => false, 'aud' => 'else', 'azp' => 'else', 'nonce' => 'bad', 'iss' => 'bad', 'exp' => time() - 30, 'sub' => '', 'email' => 'bad'] as $k => $v) {
            $this->assertNull($provider->verifiedSubject($token([$k => $v]), 'unique'));
        }
        Http::assertSentCount(1);
    }

    public function test_whatsapp_templates_and_ambiguous_submission(): void
    {
        $s = ['phone' => '123456789', 'token' => 'fake', 'version' => 'v22.0', 'language' => 'en_US', 'otp' => 'auth_code', 'notice' => 'changed'];
        $this->assertFalse(WhatsAppGateway::configured(['token' => ''] + $s));
        Http::preventStrayRequests();
        Http::fake(['https://graph.facebook.com/v22.0/123456789/messages' => Http::sequence()
            ->push(['messages' => [['id' => 'ok']]])->push(['messages' => [['id' => 'ok2']]])
            ->push(['error' => ['code' => 1]], 429)->push([], 503)]);
        $gateway = new WhatsAppGateway($s);
        $gateway->send('+12025550101', 'mobile', 'GenZpc mobile verification code: 123456. Expires in five minutes.', 'test');
        $gateway->send('+12025550101', 'notice', 'account update', 'test');
        Http::assertSent(fn ($r) => $r['template']['name'] === 'auth_code' && $r['template']['components'][1]['parameters'][0]['text'] === '123456');
        Http::assertSent(fn ($r) => $r['template']['name'] === 'changed' && ! isset($r['template']['components']));
        try {
            $gateway->send('+12025550101', 'notice', 'account update', 'test');
            $this->fail();
        } catch (DeliveryFailure $e) {
            $this->assertTrue($e->retryable);
        }
        $this->expectExceptionMessage('WhatsApp submission status unknown');
        $gateway->send('+12025550101', 'notice', 'account update', 'test');
    }
}
