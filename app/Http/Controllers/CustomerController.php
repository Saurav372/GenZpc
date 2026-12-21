<?php

namespace App\Http\Controllers;

use App\Audit;
use App\Challenges;
use App\IdentityGateway;
use App\Models\User;
use App\Sessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    private const Password = 'required|string|min:12|max:72';

    private const Proof = ['challenge' => 'required|uuid', 'code' => 'required|digits:6'];

    private const Mobile = 'required|regex:/^\+91[6-9][0-9]{9}$/D';

    public function __construct(private Challenges $proof, private Sessions $sessions) {}

    public function challenge(Request $r): array
    {
        $purpose = $r->validate(['claim' => 'sometimes|string|max:64', 'purpose' => 'required|in:register,reset,mobile,link_mobile,backup,backup_proof,replacement,google'])['purpose'];
        if ($purpose === 'google') {
            abort_unless(app()->bound(IdentityGateway::class), 503);
            $r->session()->put('google_expires', now()->addMinutes(5)->timestamp);
            $nonce = Str::random(48);
            $r->session()->put('google_nonce', $nonce);

            return ['nonce' => $nonce];
        }
        $mobile = in_array($purpose, ['mobile', 'link_mobile'], true);
        abort_if($mobile && ! app()->bound('foundation.whatsapp'), 503);
        $address = strtolower($r->validate(['destination' => $mobile ? self::Mobile : 'required|email|max:255'])['destination']);
        $context = '';
        $eligible = true;
        if (in_array($purpose, ['link_mobile', 'backup'], true)) {
            abort_unless($r->user(), 401);
            $context = $r->user()->id.':'.$r->user()->session_epoch;
        } elseif ($purpose === 'reset') {
            $user = User::whereEmail($address)->whereNotNull('email_verified_at')->first();
            $eligible = (bool) $user;
            $context = $user ? $user->id.':'.$user->session_epoch : '';
        } elseif ($purpose === 'mobile') {
            $context = (string) DB::table('login_identities')->where(['provider' => 'mobile', 'subject' => $address])->value('id');
            $eligible = $context !== '';
        } elseif (in_array($purpose, ['backup_proof', 'replacement'], true)) {
            $context = $r->validate(['reference' => 'required|uuid'])['reference'];
            $case = DB::table('recovery_requests')->where('reference', $context)->where('expires_at', '>', now())->first();
            $eligible = $case && ($purpose === 'replacement' ? ($case->state === 'approved' && hash_equals((string) $case->claim_digest, Challenges::digest((string) $r->input('claim')))) : ($case->state === 'open' && DB::table('customer_contacts')->where(['kind' => 'backup', 'normalized' => $address, 'customer_id' => $case->customer_id])->exists()));
        }

        return ['challenge' => $this->proof->issue($purpose, $address, $context, $eligible)];
    }

    private function verify(Request $r, string $purpose, string $address, string $context = ''): void
    {
        $data = $r->validate(self::Proof);
        $this->proof->consume($data['challenge'], $data['code'], $purpose, $address, $context);
    }

    public function register(Request $r): array
    {
        $data = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:255', 'password' => self::Password]);
        $email = strtolower($data['email']);
        $this->verify($r, 'register', $email);

        return DB::transaction(function () use ($email, $r, $data) {
            abort_if(User::whereEmail($email)->exists(), 409);
            $user = User::forceCreate(['name' => $data['name'], 'email' => $email, 'password' => Hash::make($data['password']), 'public_id' => (string) Str::uuid(), 'email_verified_at' => now(), 'session_epoch' => 0, 'status' => 'active']);
            $this->contact($user, 'email', $email);
            $this->sessions->start($r, $user);

            return ['id' => $user->public_id, 'csrf' => csrf_token()];
        });
    }

    private function contact(User $user, string $kind, string $address): void
    {
        abort_if(DB::table('customer_contacts')->where(['kind' => $kind, 'normalized' => $address])->exists(), 409);
        DB::table('customer_contacts')->insert(['kind' => $kind, 'customer_id' => $user->id, 'normalized' => $address, 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        if ($kind !== 'backup') {
            $this->identity($user, $kind, $address);
        }
    }

    private function identity(User $user, string $provider, string $subject): void
    {
        DB::table('login_identities')->insert(['customer_id' => $user->id, 'provider' => $provider, 'subject' => $subject, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function authenticate(Request $r, ?User $user): array
    {
        abort_unless($user && $user->status === 'active' && $user->email_verified_at, 401);
        $this->sessions->start($r, $user);

        return ['authenticated' => true, 'csrf' => csrf_token()];
    }

    public function login(Request $r): array
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string|max:72']);
        $user = User::whereEmail(strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            if (! $user) {
                Hash::make(Str::random(24));
            }
            Audit::record(null, 'customer.denied', 'customer', 'unknown');
            abort(401);
        }

        return $this->authenticate($r, $user);
    }

    public function reset(Request $r): array
    {
        $data = $r->validate(['email' => 'required|email', 'password' => self::Password]);
        $email = strtolower($data['email']);
        $user = User::whereEmail($email)->first();
        $this->verify($r, 'reset', $email, $user ? $user->id.':'.$user->session_epoch : '');
        abort_unless($user, 422);
        DB::transaction(function () use ($user, $data) {
            $changed = DB::table('users')->where('id', $user->id)->where('session_epoch', $user->session_epoch)->update(['password' => Hash::make($data['password']), 'session_epoch' => $user->session_epoch + 1, 'remember_token' => null]);
            abort_unless($changed, 409);
            Challenges::notify($user->id);
            Audit::record(null, 'password.reset', 'customer', $user->id);
        });

        return ['updated' => true];
    }

    public function mobile(Request $r): array
    {
        abort_unless(app()->bound('foundation.whatsapp'), 503);
        $number = $r->validate(['mobile' => self::Mobile])['mobile'];
        $identity = DB::table('login_identities')->where(['provider' => 'mobile', 'subject' => $number])->first();
        $this->verify($r, 'mobile', $number, (string) ($identity->id ?? ''));
        abort_unless($identity, 401);

        return $this->authenticate($r, User::where('id', DB::table('login_identities')->select('customer_id')->where('id', $identity->id))->first());
    }

    private function googleSubject(Request $r): string
    {
        $token = $r->validate(['credential' => 'required|string|max:8192'])['credential'];
        $nonce = $r->session()->pull('google_nonce');
        abort_unless($nonce && $r->session()->pull('google_expires') > now()->timestamp && app()->bound(IdentityGateway::class), 403);
        $subject = app(IdentityGateway::class)->verifiedSubject($token, $nonce);
        abort_unless($subject, 403);

        return hash('sha256', $subject);
    }

    public function google(Request $r): array
    {
        $subject = $this->googleSubject($r);

        return $this->authenticate($r, User::find(DB::table('login_identities')->where(['provider' => 'google', 'subject' => $subject])->value('customer_id')));
    }

    public function link(Request $r): array
    {
        $data = $r->validate(['kind' => 'required|in:mobile,backup,google', 'password' => 'required|string|max:72']);
        $user = $r->user();
        $kind = $data['kind'];
        abort_if($kind === 'mobile' && ! app()->bound('foundation.whatsapp'), 503);
        abort_unless(Hash::check($data['password'], $user->password), 403);
        if ($kind === 'google') {
            $address = $this->googleSubject($r);
        } else {
            $address = strtolower($r->validate(['destination' => $kind === 'mobile' ? self::Mobile : 'required|email|max:255'])['destination']);
            abort_if($address === $user->email, 422);
            $this->verify($r, $kind === 'mobile' ? 'link_mobile' : 'backup', $address, $user->id.':'.$user->session_epoch);
        }

        return DB::transaction(function () use ($user, $kind, $address, $r) {
            $current = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($current->session_epoch === $user->session_epoch, 409);
            abort_if(DB::table('login_identities')->where('provider', $kind)->where(fn ($q) => $q->where('customer_id', $user->id)->orWhere('subject', $address))->exists() || DB::table('customer_contacts')->where(['customer_id' => $user->id, 'kind' => $kind])->exists(), 409);
            Challenges::notify($user->id);
            if ($kind === 'google') {
                $this->identity($user, $kind, $address);
            } else {
                $this->contact($user, $kind, $address);
            }
            $user->increment('session_epoch');
            $this->sessions->start($r, $user);
            Audit::record(null, 'identity.linked', 'customer', $user->id, ['kind' => $kind]);

            return ['linked' => true, 'csrf' => csrf_token()];
        });
    }

    public function codes(Request $r): array
    {
        $user = $r->user();
        abort_unless(Hash::check($r->validate(['password' => 'required|string'])['password'], $user->password), 403);

        return DB::transaction(function () use ($user) {
            $current = User::lockForUpdate()->findOrFail($user->id);
            abort_if($current->session_epoch !== $user->session_epoch, 409);
            DB::table('recovery_codes')->where('customer_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $codes = [];
            for ($i = 0; $i < 8; $i++) {
                $codes[] = $code = Str::random(24);
                DB::table('recovery_codes')->insert(['customer_id' => $user->id, 'code_digest' => Challenges::digest($code), 'created_at' => now(), 'updated_at' => now()]);
            }
            Audit::record(null, 'recovery.codes', 'customer', $user->id);

            return ['codes' => $codes];
        });
    }

    public function profile(Request $r): array
    {
        $user = $r->user();

        return ['id' => $user->public_id, 'name' => $user->name, 'contacts_verified' => $user->email_verified_at && DB::table('customer_contacts')->where(['customer_id' => $user->id, 'kind' => 'mobile'])->whereNotNull('verified_at')->exists()];
    }
}
