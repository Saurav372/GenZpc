<?php

namespace Tests\Feature;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RecoveryProbeJob implements ShouldQueue
{
    public function handle(): void
    {
        // No side effects.
    }
}

class QueueRecoveryTest extends TestCase
{
    use DatabaseMigrations;

    public function test_expired_reservation_can_be_reclaimed(): void
    {
        config(['queue.connections.database.retry_after' => 2]);
        $queue = Queue::connection('database');
        $queue->push(new RecoveryProbeJob);
        $first = $queue->pop();
        $this->assertNotNull($first);
        $this->assertSame(1, $first->attempts());
        $this->assertNull($queue->pop());
        DB::table('jobs')->where('id', $first->getJobId())->update(['reserved_at' => time() - 3]);
        $second = $queue->pop();
        $this->assertNotNull($second);
        $this->assertSame(2, $second->attempts());
        $second->delete();
        $this->assertSame(0, DB::table('jobs')->count());
    }
}
