<?php

namespace App;

use Illuminate\Encryption\Encrypter;

final class ReleaseReadiness
{
    /** Static configuration checks only. Never return secret values or contact providers. */
    public function issues(): array
    {
        $issues = [];
        $hosts = array_map(fn (string $name) => config("foundation.$name"), ['customer', 'staff', 'api']);
        if (! in_array(config('app.env'), ['staging', 'production'], true) || config('app.debug')) {
            $issues[] = 'environment';
        }
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true) ?: '';
        }
        if (! Encrypter::supported($key, config('app.cipher'))) {
            $issues[] = 'application key';
        }
        $expected = config('app.env') === 'staging'
            ? ['staging.genzpc.com', 'admin-staging.genzpc.com', 'api-staging.genzpc.com']
            : ['genzpc.com', 'admin.genzpc.com', 'api.genzpc.com'];
        if ($hosts !== $expected || config('app.url') !== 'https://'.$hosts[0]) {
            $issues[] = 'environment host mapping';
        }
        $db = config('database.connections.mariadb');
        if (config('database.default') !== 'mariadb' || ! extension_loaded('pdo_mysql') || ! empty($db['url'])
            || empty($db['database']) || empty($db['password']) || empty($db['username']) || strtolower($db['username']) === 'root') {
            $issues[] = 'dedicated MariaDB configuration';
        }
        if (! ExecutionProfile::valid()) {
            $issues[] = 'execution profile';
        }
        if (config('foundation.bounded_worker') !== false) {
            $issues[] = 'bounded worker incompatible with this release target';
        }
        if (config('session.driver') !== 'database' || ! config('session.encrypt') || config('queue.default') !== 'database'
            || config('cache.default') !== 'database' || config('queue.connections.database.retry_after') <= 45) {
            $issues[] = 'database sessions, queue or cache';
        }
        if (! preg_match('~^https://[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.cloudflareaccess\.com$~D', (string) config('foundation.issuer')) || blank(config('foundation.audience'))) {
            $issues[] = 'Cloudflare Access';
        }
        if (! $this->mailConfigured()) {
            $issues[] = 'authenticated TLS mail transport';
        }

        return $issues;
    }

    public function mailConfigured(): bool
    {
        $smtp = config('mail.mailers.smtp');
        $from = config('mail.from.address');

        return config('mail.default') === 'smtp' && empty($smtp['url'])
            && in_array($smtp['scheme'], ['smtp', 'smtps'], true) && $smtp['require_tls'] === true
            && filled($smtp['username']) && filled($smtp['password']) && filled($smtp['host'])
            && filter_var($smtp['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])
            && filter_var($from, FILTER_VALIDATE_EMAIL) && ! str_ends_with(strtolower($from), '@example.com');
    }
}
