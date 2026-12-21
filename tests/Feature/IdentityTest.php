<?php

namespace Tests\Feature;

use App\IdentityGateway;
use App\NotificationGateway;
use App\Recovery;
use App\StaffAccess;
use App\StaffAccounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use RefreshDatabase;

    private const Base = 'https://genzpc.com/account/';

    private string $password;

    private NotificationGateway $sink;

    protected function setUp(): void
    {
        parent::setUp();
        $this->password = Str::random(24);
        $this->sink = new class implements NotificationGateway
        {
            public array $codes = [];

            public function send(string $destination, string $purpose, string $message, string $key): void
            {
                if (preg_match('/code: (\d{6})/', $message, $match)) {
                    $this->codes[$key] = $match[1];
                }
            }
        };
        $this->app->instance(NotificationGateway::class, $this->sink);
        $this->app->instance('foundation.whatsapp', $this->sink);
    }

    private function challenge(string $purpose, string $destination, array $extra = []): array
    {
        $id = $this->postJson(self::Base.'challenge', compact('purpose', 'destination') + $extra)->assertOk()->json('challenge');

        return ['challenge' => $id, 'code' => $this->sink->codes[$id]];
    }

    private function register(): string
    {
        $email = 'buyer@example.test';
        $proof = $this->challenge('register', $email);
        $body = ['email' => $email, 'name' => 'Buyer', 'password' => $this->password] + $proof;
        $res = $this->postJson(self::Base.'register', $body)->assertOk();
        $this->withCredentials()->withCookie('__Host-genz_customer', $res->getCookie('__Host-genz_customer')->getValue());
        $this->postJson(self::Base.'register', $body)->assertUnprocessable();

        return $res->json('id');
    }

    public function test_customer_proof_is_single_use_and_reset_revokes_session(): void
    {
        $this->register();
        $this->getJson(self::Base.'profile')->assertOk()->assertJsonPath('contacts_verified', false);
        $this->travel(61)->seconds();
        $email = 'buyer@example.test';
        $proof = $this->challenge('reset', $email);
        $this->postJson(self::Base.'reset', ['email' => $email, 'password' => Str::random(24)] + $proof)->assertOk();
        $this->getJson(self::Base.'profile')->assertUnauthorized();
        $this->postJson(self::Base.'challenge', ['purpose' => 'backup', 'destination' => 'backup@example.test'])->assertUnauthorized();
        $this->postJson(self::Base.'login', ['email' => $email, 'password' => $this->password])->assertUnauthorized();
    }

    public function test_verified_mobile_binding_and_login(): void
    {
        $this->register();
        $number = '+919876543210';
        $proof = $this->challenge('link_mobile', $number);
        $this->postJson(self::Base.'link', ['kind' => 'mobile', 'password' => $this->password, 'destination' => $number] + $proof)->assertOk();
        $this->travel(61)->seconds();
        $proof = $this->challenge('mobile', $number);
        $this->postJson(self::Base.'mobile', ['mobile' => $number] + $proof)->assertOk();
        $this->postJson(self::Base.'mobile', ['mobile' => $number] + $proof)->assertUnprocessable();
    }

    public function test_reviewed_recovery_requires_customer_claim_and_verified_replacement(): void
    {
        $this->seed();
        $staff = app(StaffAccounts::class)->create('owner@example.test', 'Owner', Str::random(20));
        $id = $this->register();
        $code = $this->postJson(self::Base.'codes', ['password' => $this->password])->assertOk()->json('codes.0');
        $request = Request::create('/', 'POST', ['customer' => $id]);
        $request->setUserResolver(fn () => $staff);
        $request->attributes->set('mfa_at', now());
        $service = app(Recovery::class);
        $access = app(StaffAccess::class);
        $reference = $service->open($request, $access)['reference'];
        $claim = $this->postJson(self::Base.'recovery/prove', compact('reference', 'code'))->assertOk()->json('claim');
        $second = $service->open($request, $access)['reference'];
        $this->postJson(self::Base.'recovery/prove', ['reference' => $second, 'code' => $code])->assertUnprocessable();
        $request->merge(['reference' => $reference, 'approve' => true]);
        $service->review($request, $access);
        $email = 'new@example.test';
        $proof = $this->challenge('replacement', $email, compact('reference', 'claim'));
        $this->postJson(self::Base.'recovery/complete', compact('reference', 'claim', 'email') + ['password' => Str::random(24)] + $proof)->assertOk();
        $this->getJson(self::Base.'profile')->assertUnauthorized();
        $this->assertDatabaseHas('users', ['email' => $email, 'session_epoch' => 1]);
        $this->assertDatabaseHas('audit_events', ['action' => 'recovery.complete']);
        $this->assertStringNotContainsString($code, DB::table('audit_events')->get()->toJson());
    }

    public function test_google_only_accepts_verified_linked_subject_and_single_use_nonce(): void
    {
        $this->register();
        $this->app->instance(IdentityGateway::class, new class implements IdentityGateway
        {
            public function verifiedSubject(string $credential, string $nonce): ?string
            {
                return $credential === 'proof-'.$nonce ? 'provider-id' : null;
            }
        });
        $nonce = fn () => $this->postJson(self::Base.'challenge', ['purpose' => 'google'])->assertOk()->json('nonce');
        $this->postJson(self::Base.'google', ['credential' => 'proof-'.$nonce()])->assertUnauthorized();
        $res = $this->postJson(self::Base.'link', ['kind' => 'google', 'password' => $this->password, 'credential' => 'proof-'.$nonce()])->assertOk();
        $this->withCookie('__Host-genz_customer', $res->getCookie('__Host-genz_customer')->getValue());
        $credential = 'proof-'.$nonce();
        $this->postJson(self::Base.'google', compact('credential'))->assertOk();
        $this->postJson(self::Base.'google', compact('credential'))->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_backup_email_can_prove_recovery_but_cannot_log_in(): void
    {
        $this->seed();
        $staff = app(StaffAccounts::class)->create('owner@example.test', 'Owner', Str::random(20));
        $id = $this->register();
        $backup = 'backup@example.test';
        $res = $this->postJson(self::Base.'link', ['kind' => 'backup', 'password' => $this->password, 'destination' => $backup] + $this->challenge('backup', $backup))->assertOk();
        $this->assertDatabaseMissing('login_identities', ['subject' => $backup]);
        $this->withCookie('__Host-genz_customer', $res->getCookie('__Host-genz_customer')->getValue());
        $this->travel(65)->seconds();
        $request = Request::create('/', 'POST', ['customer' => $id]);
        $request->setUserResolver(fn () => $staff);
        $reference = app(Recovery::class)->open($request, app(StaffAccess::class))['reference'];
        $proof = $this->challenge('backup_proof', $backup, compact('reference'));
        $this->postJson(self::Base.'recovery/prove', compact('reference', 'backup') + $proof)->assertOk();
        $this->assertDatabaseHas('recovery_requests', ['state' => 'proven', 'proof_kind' => 'backup']);
    }

    public function test_proof_attempt_limit_and_expiry(): void
    {
        $email = 'buyer@example.test';
        $proof = $this->challenge('register', $email);
        $body = ['name' => 'Buyer', 'email' => $email, 'password' => $this->password] + $proof;
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::Base.'register', ['code' => '000000'] + $body)->assertUnprocessable();
        }
        $this->postJson(self::Base.'register', $body)->assertUnprocessable();
        $this->travel(2)->minutes();
        $proof = $this->challenge('register',$email);
        $this->travel(6)->minutes();
        $this->postJson(self::Base.'register',$proof + $body)->assertUnprocessable();
        $this->assertDatabaseCount('users',0);
    }
}
