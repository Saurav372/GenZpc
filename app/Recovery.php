<?php

namespace App;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Recovery
{
    public function open(Request $r, StaffAccess $access): array
    {
        $staff = $r->user('staff');
        $access->require($staff, 'recovery.open');
        $id = $r->validate(['customer' => 'required|uuid'])['customer'];

        return DB::transaction(function () use ($id, $staff) {
            $user = User::where('public_id', $id)->lockForUpdate()->firstOrFail();
            $reference = (string) Str::uuid();
            DB::table('recovery_requests')->insert(['reference' => $reference, 'customer_id' => $user->id, 'opened_by' => $staff->id, 'epoch' => $user->session_epoch, 'state' => 'open', 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);
            Audit::record($staff->id, 'recovery.open', 'case', $reference, ['customer' => $user->id]);

            return ['reference' => $reference];
        });
    }

    private function current(string $reference, string $state): object
    {
        $case = DB::table('recovery_requests')->where(['reference' => $reference, 'state' => $state])->where('expires_at', '>', now())->lockForUpdate()->first();
        abort_unless($case && DB::table('users')->where(['id' => $case->customer_id, 'session_epoch' => $case->epoch, 'status' => 'active'])->exists(), 422);

        return $case;
    }

    public function prove(Request $r, Challenges $proof): array
    {
        $data = $r->validate(['reference' => 'required|uuid', 'code' => 'required|string|max:64', 'challenge' => 'nullable|uuid', 'backup' => 'required_with:challenge|email']);
        $reference = $data['reference'];
        $backup = ! empty($data['challenge']);
        if ($backup) {
            $proof->consume($data['challenge'], $data['code'], 'backup_proof', strtolower($data['backup']), $reference);
        }

        return DB::transaction(function () use ($reference, $data, $backup) {
            $case = $this->current($reference, 'open');
            if (! $backup) {
                $used = DB::table('recovery_codes')->where(['customer_id' => $case->customer_id, 'code_digest' => Challenges::digest($data['code'])])->whereNull('consumed_at')->whereNull('revoked_at')->update(['consumed_at' => now()]);
                abort_unless($used === 1, 422);
            }
            $claim = Str::random(48);
            DB::table('recovery_requests')->where('id', $case->id)->update(['state' => 'proven', 'proof_kind' => $backup ? 'backup' : 'code', 'claim_digest' => Challenges::digest($claim), 'updated_at' => now()]);
            Audit::record(null, 'recovery.proven', 'case', $reference);

            return ['claim' => $claim];
        });
    }

    public function review(Request $r, StaffAccess $access): array
    {
        $data = $r->validate(['reference' => 'required|uuid', 'approve' => 'required|boolean']);
        $staff = $r->user('staff');
        $approve = $r->boolean('approve');
        $access->require($staff, $approve ? 'recovery.approve' : 'recovery.reject');
        abort_if(Carbon::parse($r->attributes->get('mfa_at'))->lt(now()->subMinutes(10)), 403);

        return DB::transaction(function () use ($data, $staff, $approve) {
            $case = $this->current($data['reference'], 'proven');
            $state = $approve ? 'approved' : 'rejected';
            DB::table('recovery_requests')->where('id', $case->id)->update(['state' => $state, 'reviewed_by' => $staff->id, 'updated_at' => now()]);
            Audit::record($staff->id, 'recovery.'.$state, 'case', $case->reference);

            return ['state' => $state];
        });
    }

    public function complete(Request $r, Challenges $proof): array
    {
        $data = $r->validate(['reference' => 'required|uuid', 'claim' => 'required|string|size:48', 'email' => 'required|email|max:255', 'password' => 'required|string|min:12|max:72', 'challenge' => 'required|uuid', 'code' => 'required|digits:6']);
        $email = strtolower($data['email']);
        $proof->consume($data['challenge'], $data['code'], 'replacement', $email, $data['reference']);

        return DB::transaction(function () use ($data, $email) {
            $case = $this->current($data['reference'], 'approved');
            abort_unless(hash_equals($case->claim_digest, Challenges::digest($data['claim'])), 403);
            $user = User::lockForUpdate()->findOrFail($case->customer_id);
            abort_unless($user->session_epoch === $case->epoch, 409);
            abort_if(User::where('email', $email)->where('id', '!=', $user->id)->exists(), 409);
            Challenges::notify($user->id);
            foreach (['login_identities', 'customer_contacts'] as $table) {
                DB::table($table)->where('customer_id', $user->id)->delete();
            }
            DB::table('recovery_codes')->where('customer_id', $user->id)->update(['revoked_at' => now()]);
            DB::table('customer_contacts')->insert(['customer_id' => $user->id, 'kind' => 'email', 'normalized' => $email, 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('login_identities')->insert(['customer_id' => $user->id, 'provider' => 'email', 'subject' => $email, 'created_at' => now(), 'updated_at' => now()]);
            $user->forceFill(['email' => $email, 'email_verified_at' => now(), 'password' => Hash::make($data['password']), 'remember_token' => null, 'session_epoch' => $user->session_epoch + 1])->save();
            DB::table('recovery_requests')->where('id', $case->id)->update(['state' => 'complete', 'claim_digest' => null, 'updated_at' => now()]);
            Audit::record(null,'recovery.complete','case',$case->reference,['customer' => $user->id]);

            return ['updated' => true];
        });
    }
}
