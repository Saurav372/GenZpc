<?php

use App\DispatchOutbox;
use App\ExecutionProfile;
use App\FoundationTick;
use App\IdentityGateway;
use App\Models\BuildRecord;
use App\ReleaseReadiness;
use App\StaffAccounts;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('foundation:preflight', function (ReleaseReadiness $checks) {
    $issues = $checks->issues();
    if (ExecutionProfile::shared() && ! ExecutionProfile::supportsWatchdog()) {
        $issues[] = 'CLI PCNTL watchdog';
    }
    foreach ($issues as $label) {
        $this->error('Pending: '.$label);
    }
    foreach ([IdentityGateway::class => 'Google', 'foundation.whatsapp' => 'WhatsApp'] as $adapter => $label) {
        if (! app()->bound($adapter)) {
            $this->warn($label.' adapter unavailable.');
        }
    }
    $this->info(config('foundation.enabled') === true ? 'HTTP release flag on.' : 'HTTP release flag off.');
    $this->info('Static configuration only. Host and provider acceptance still required.');

    return $issues === [] ? 0 : 1;
});
Artisan::command('staff:bootstrap {email} {name}', function (StaffAccounts $accounts) {
    if (! $this->input->isInteractive() || ! $this->confirm('Enroll the first Super Admin?')) {
        return 1;
    }
    $password = $this->secret('Staff password (14–72 bytes)');
    if (! $password || ! hash_equals($password, (string) $this->secret('Repeat password'))) {
        return 1;
    }
    $accounts->create($this->argument('email'), $this->argument('name'), $password);
    $this->info('Account created. Complete MFA through the protected staff login.');

    return 0;
});
Artisan::command('foundation:dispatch', function (DispatchOutbox $dispatcher) {
    $this->info((string) $dispatcher->run());
});
Artisan::command('foundation:cleanup', function () {
    BuildRecord::expireGuests();
    foreach (['admin_sessions', 'customer_sessions', 'verification_challenges'] as $table) {
        DB::table($table)->where('expires_at', '<=', now())->delete();
    }
});
Artisan::command('foundation:tick', function (FoundationTick $tick) {
    if (! $tick->run()) {
        $this->error('C1 tick was blocked or failed. Review scheduler health.');

        return 1;
    }
    $this->info('C1 tick completed.');

    return 0;
});
if (! ExecutionProfile::valid()) {
    return;
}
if (ExecutionProfile::shared()) {
    Schedule::command('foundation:tick')->everyFifteenMinutes();

    return;
}
if (config('foundation.bounded_worker')) {
    Schedule::command('queue:work database --stop-when-empty --max-time=45 --max-jobs=50 --timeout=45 --tries=3')->everyMinute()->withoutOverlapping(5);
}
Schedule::command('foundation:dispatch')->everyMinute()->withoutOverlapping(5);
Schedule::command('foundation:cleanup')->hourly()->withoutOverlapping(10);
