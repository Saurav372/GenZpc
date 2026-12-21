<?php

namespace App;

interface EventConsumer
{
    /** Deduplicate effects with the stable event key, including after a lost acknowledgement. */
    public function deliver(string $eventKey, string $subject, array $references): void;
}
