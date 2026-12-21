<?php

use App\WebhookInbox;

return [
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
