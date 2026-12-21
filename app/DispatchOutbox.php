<?php

namespace App;

use App\Jobs\DeliverEvent;

class DispatchOutbox
{
    public function __construct(private OutboxStore $store) {}

    public function run(): int
    {
        if (! ExecutionProfile::valid() || ExecutionProfile::shared()) {
            throw new \LogicException('Shared cron requires foundation:tick');
        }
        $count = 0;
        while ($count < 100 && ($row = $this->store->claim(now(), 180))) {
            dispatch(new DeliverEvent($row->id, $row->lease_token));
            $count++;
        }

        return $count;
    }
}
