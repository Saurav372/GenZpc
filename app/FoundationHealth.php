<?php

namespace App;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class FoundationHealth
{
    /** Counts only. No addresses, queue payloads, provider errors or proof material. */
    public function snapshot(): array
    {
        $last = DB::table('foundation_ticks')->where('state', 'completed')->latest('id')->first();
        $minutes = fn ($at) => $at === null ? null : max(0, (int) Carbon::parse($at)->diffInMinutes(now()));
        $age = $minutes($last?->finished_at);
        $events = DB::table('outbox_events')->whereIn('state', ['leased', 'pending']);
        $notices = DB::table('foundation_deliveries')->where('state', 'pending');
        $jobs = DB::table('jobs')->where('queue', 'default');
        $first = (clone $jobs)->min('created_at');
        $oldest = max($minutes((clone $events)->min('created_at')) ?? 0, $minutes((clone $notices)->min('created_at')) ?? 0, $first === null ? 0 : (int) floor((now()->timestamp - $first) / 60));
        $failed = DB::table('outbox_events')->where('state', 'failed')->count() + DB::table('failed_jobs')->count() + DB::table('foundation_deliveries')->where('kind', 'notice')->where('state', 'failed')->count();
        $uncertain = DB::table('foundation_deliveries')->where('state', 'uncertain')->count();
        $proofs = DB::table('foundation_deliveries')->where('kind', 'proof')->whereIn('state', ['failed', 'uncertain'])->where('updated_at', '>=', now()->subHour())->count();
        $quarantined = DB::table('webhook_events')->where('state', 'quarantined')->count();
        $overlap = DB::table('foundation_ticks')->where('state', 'overlap')->where('started_at', '>=', now()->subHour())->count();
        $lastState = DB::table('foundation_ticks')->latest('id')->value('state');
        $critical = $age === null || $age >= 35 || $oldest >= 60 || $failed || $uncertain || $proofs >= 3 || $lastState === 'failed';

        return ['status' => $critical ? 'critical' : (($age >= 20 || $oldest >= 30 || $overlap || $quarantined || $proofs) ? 'warning' : 'ok'),
            'last_completed_utc' => $last?->finished_at, 'latest_run' => $lastState, 'duration_ms' => $last?->duration_ms, 'processed' => $last?->processed,
            'retries_or_recoveries' => $last?->recovered, 'pending_jobs' => $jobs->count(), 'pending_outbox' => $events->count(), 'pending_notices' => $notices->count(),
            'oldest_minutes' => $oldest, 'failed' => $failed, 'uncertain' => $uncertain, 'proof_issues_last_hour' => $proofs, 'quarantined_webhooks' => $quarantined, 'overlaps_last_hour' => $overlap, 'database' => 'reachable', 'smtp_configured' => app(ReleaseReadiness::class)->mailConfigured()];
    }
}
