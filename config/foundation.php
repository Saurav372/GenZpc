<?php

use App\WebhookInbox;

return [
    'execution_mode' => env('FOUNDATION_EXECUTION_MODE', 'worker'),
    'cron_minutes' => filter_var(env('FOUNDATION_CRON_INTERVAL', 15), FILTER_VALIDATE_INT),
    'tick_seconds' => filter_var(env('FOUNDATION_TICK_MAX_SECONDS', 45), FILTER_VALIDATE_INT),
    'tick_jobs' => filter_var(env('FOUNDATION_TICK_MAX_JOBS', 50), FILTER_VALIDATE_INT),
    'enabled' => env('C1_RELEASE_ENABLED', false),
    'staff' => env('STAFF_HOST', 'admin.genzpc.com'),
    'customer' => env('CUSTOMER_HOST', 'genzpc.com'),
    'api' => env('API_HOST', 'api.genzpc.com'),
    'issuer' => env('CLOUDFLARE_ACCESS_ISSUER', ''),
    'audience' => env('CLOUDFLARE_ACCESS_AUD', ''),
    'bounded_worker' => env('FOUNDATION_BOUNDED_WORKER', false),
    'providers' => [],
    'webhooks' => [], 'consumers' => ['webhook.received' => ['class' => WebhookInbox::class]],
];
