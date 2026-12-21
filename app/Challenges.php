<?php

namespace App;

use App\Jobs\SendProof;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class Challenges
{
    public static function digest(string ...$parts): string
    {
        return hash_hmac('sha256', json_encode($parts, JSON_THROW_ON_ERROR), config('app.key'));
    }

    public function issue(string $purpose, string $destination, string $context, bool $eligible = true): string
    {
        $id = (string) Str::uuid();
        $digest = self::digest($purpose, $destination, $context);
        $key = 'proof:'.self::digest($destination);
        if (ExecutionProfile::shared() && ! Cache::add($key.':cooldown', 1, 60)) {
            return $id;
        }
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return $id;
        }
        RateLimiter::hit($key, 60);
        if (! $eligible) {
            return $id;
        }
        $code = (string) random_int(100000, 999999);
        DB::transaction(function () use ($digest, $purpose, $id, $code, $destination) {
            DB::table('verification_challenges')->where('context_digest', $digest)->whereNull('used_at')->update(['used_at' => now()]);
            DB::table('verification_challenges')->insert(['id' => $id, 'purpose' => $purpose, 'proof_digest' => self::digest($id, $code), 'context_digest' => $digest, 'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()]);
            if (ExecutionProfile::shared()) {
                app(SharedDelivery::class)->register($id, $destination, $purpose, $code);

                return;
            }
            dispatch((new SendProof($destination, $purpose, $code, $id))->afterCommit());
        });

        return $id;
    }

    public function consume(string $id, string $code, string $purpose, string $destination, string $context): void
    {
        $valid = DB::transaction(function () use ($id, $code, $purpose, $destination, $context) {
            $q = DB::table('verification_challenges')->where('id', $id)->whereNull('used_at')->where('expires_at', '>', now())->where('attempts', '<', 5);
            $challenge = $q->lockForUpdate()->first();
            if (! $challenge) {
                return false;
            }
            if (! hash_equals($challenge->context_digest, self::digest($purpose, $destination, $context)) || ! hash_equals($challenge->proof_digest, self::digest($id, $code))) {
                $q->increment('attempts');

                return false;
            }

            return $q->update(['used_at' => now()]) === 1;
        });
        abort_unless($valid, 422, 'Invalid or expired proof.');
    }

    public static function notify(int $customer): void
    {
        foreach (DB::table('customer_contacts')->where('customer_id', $customer)->pluck('normalized') as $address) {
            if (ExecutionProfile::shared()) {
                app(SharedDelivery::class)->register((string) Str::uuid(), $address, 'notice');

                continue;
            }
            dispatch((new SendProof($address, 'notice', '', (string) Str::uuid()))->afterCommit());
        }
    }
}
