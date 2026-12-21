<?php

namespace App;

interface NotificationGateway
{
    /** Implementations must deduplicate by key and never log proof material. */
    public function send(string $destination, string $purpose, string $message, string $key): void;
}
