<?php

namespace App;

interface NotificationGateway
{
    /**
     * Return only on provider acceptance. Reuse the stable key for provider deduplication where supported.
     * Throw DeliveryFailure only for confirmed non-acceptance. Other errors have uncertain outcome.
     * Never log destinations, credentials or message content.
     */
    public function send(string $destination, string $purpose, string $message, string $key): void;
}
