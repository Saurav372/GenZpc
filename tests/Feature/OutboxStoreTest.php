<?php

namespace Tests\Feature;

use App\OutboxStore;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class OutboxStoreTest extends TestCase
{
    use DatabaseMigrations;

    public function test_enqueue_requires_a_transaction(): void
    {
        $this->expectException(LogicException::class);
        (new OutboxStore)->enqueue('one', 'notice', 'subject', [], CarbonImmutable::now());
    }

    public function test_enqueue_rolls_back_with_business_transaction(): void
    {
        DB::beginTransaction();
        (new OutboxStore)->enqueue('rolled-back', 'notice', 'subject', [], CarbonImmutable::now());
        DB::rollBack();
        $this->assertSame(0, DB::table('outbox_events')->count());
    }

    public function test_leases_are_recovered_and_stale_tokens_are_fenced(): void
    {
        $at = CarbonImmutable::parse('2026-01-01 00:00:00');
        $store = new OutboxStore;
        DB::beginTransaction();
        $id = $store->enqueue('event-1', 'notice', 'subject-1', ['ref' => '42'], $at->addSeconds(10));
        DB::commit();
        $this->assertNull($store->claim($at, 30));
        $one = $store->claim($at->addSeconds(10), 30);
        $this->assertNotNull($one);
        $this->assertNull($store->claim($at->addSeconds(11), 30));
        $this->assertFalse($store->acknowledge($id, $one->lease_token, $at->addSeconds(40)));
        $two = $store->claim($at->addSeconds(40), 30);
        $this->assertNotNull($two);
        $this->assertNotSame($one->lease_token, $two->lease_token);
        $this->assertFalse($store->acknowledge($id, $one->lease_token, $at->addSeconds(41)));
        $this->assertTrue($store->retry($id, $two->lease_token, $at->addSeconds(41), $at->addSeconds(60)));
        $this->assertNull($store->claim($at->addSeconds(59), 30));
        $three = $store->claim($at->addSeconds(60), 30);
        $this->assertNotNull($three);
        $this->assertSame(3, (int) $three->attempts);
        $this->assertTrue($store->acknowledge($id, $three->lease_token, $at->addSeconds(61)));
        $this->assertNull($store->claim($at->addSeconds(100), 30));
    }
}
