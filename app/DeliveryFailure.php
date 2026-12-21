<?php

namespace App;

/** Only classify a failure as retryable when the provider did not accept the submission. */
final class DeliveryFailure extends \RuntimeException
{
    public function __construct(public readonly bool $retryable, public readonly int $retryAfterSeconds = 0)
    {
        parent::__construct('Delivery rejected');
    }
}
