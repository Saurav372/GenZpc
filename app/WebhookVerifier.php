<?php

namespace App;

interface WebhookVerifier
{
    /** Verify the exact request bytes and signed timestamp against the configured provider account. */
    public function verify(object $provider, string $body, array $headers): ?SignedEvent;
}
