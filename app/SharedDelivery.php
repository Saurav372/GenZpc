<?php

namespace App;

use App\Jobs\SendProof;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SharedDelivery
{
    /** Persist no proof or proof destination. Only a notice needs the old contact after recovery. */
    public function register(string $id, string $address, string $purpose, #[\SensitiveParameter] string $code = ''): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException('Delivery requires an open transaction');
        }
        $notice = $purpose === 'notice';
        DB::table('foundation_deliveries')->insert(['id' => $id, 'kind' => $notice ? 'notice' : 'proof', 'channel' => str_starts_with($address, '+') ? 'mobile' : 'email', 'recipient' => $notice ? encrypt($address) : null, 'state' => $notice ? 'pending' : 'request', 'available_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::afterCommit(function () use ($id, $address, $purpose, $code) {
            $send = function () use ($id, $address, $purpose, $code) {
                try {
                    $this->attempt($id, $address, $purpose, $code);
                } catch (Throwable) {
                    report(new \RuntimeException('Immediate delivery tracking failed'));
                }
            };
            // Finish the HTTP response before provider latency can disclose account eligibility.
            if (request()->route() !== null) {
                \Illuminate\Support\defer($send, always: true);
            } else {
                $send();
            }
        });
    }

    public function nextNotice(): bool
    {
        $id = DB::table('foundation_deliveries')->where('kind', 'notice')->where('state', 'pending')->where('available_at', '<=', now())->orderBy('available_at')->orderBy('id')->value('id');

        return $id !== null && $this->attempt($id, null, 'notice', '');
    }

    private function attempt(string $id, ?string $address, string $purpose, #[\SensitiveParameter] string $code): bool
    {
        $notice = $purpose === 'notice';
        $query = DB::table('foundation_deliveries')->where('id', $id);
        $claimed = (clone $query)->where('state', $notice ? 'pending' : 'request')->where('available_at', '<=', now())->where('attempts', '<', 5)->update(['state' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]);
        if (! $claimed) {
            return false;
        }
        $row = $query->first();
        $available = now();
        try {
            $address ??= decrypt($row->recipient);
            $job = new SendProof($address, $purpose, $code, $id);
            $state = $job->submit() ? 'accepted' : 'expired';
        } catch (DeliveryFailure $failure) {
            $state = 'failed';
            if ($notice && $failure->retryable && $row->attempts < 5) {
                $state = 'pending';
                $available = now()->addSeconds(max(ExecutionProfile::retryMinutes($row->attempts) * 60, $failure->retryAfterSeconds));
            }
        } catch (Throwable) {
            // Unknown acceptance must never cause a blind SMTP resend.
            $state = 'uncertain';
        }
        DB::transaction(function () use ($query, $row, $state, $available, $notice, $id) {
            $changed = $query->where('state', 'sending')->where('attempts', $row->attempts)->update(['state' => $state, 'available_at' => $available, 'recipient' => $state === 'pending' ? $row->recipient : null, 'updated_at' => now()]);
            if (! $changed) {
                return;
            }
            if (! $notice && $state === 'failed') {
                DB::table('verification_challenges')->where('id', $id)->whereNull('used_at')->update(['used_at' => now()]);
            }
            if ($notice || in_array($state, ['failed', 'uncertain'], true)) {
                Audit::record(null, 'delivery.'.$state, 'notification', $id, ['kind' => $row->kind, 'channel' => $row->channel, 'attempt' => $row->attempts]);
            }
        });

        return true;
    }

    public function recover(): int
    {
        // A killed submitter may already have contacted SMTP. Quarantine rather than replay.
        return DB::transaction(function () {
            $stale = DB::table('foundation_deliveries')->whereIn('state', ['sending', 'request'])
                ->where('updated_at', '<=', now()->subMinutes(5));
            $ids = (clone $stale)->orderBy('updated_at')->limit(500)->pluck('id');
            $count = $stale->whereIn('id', $ids)->update(['state' => 'uncertain', 'recipient' => null, 'updated_at' => now()]);
            if ($count > 0) {
                Audit::record(null, 'delivery.interrupted', 'foundation', 'shared_cron', ['count' => $count]);
            }

            return $count;
        });
    }
}
