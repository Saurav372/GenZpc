<?php

namespace Tests\Unit;

use App\StockAvailability;
use PHPUnit\Framework\TestCase;

class StockAvailabilityTest extends TestCase
{
    public function test_net_availability_and_alert_transitions(): void
    {
        $empty = new StockAvailability(8, 8, 5);
        $this->assertSame(['label' => 'Out of Stock', 'availability' => 'out_of_stock', 'purchasable' => false], $empty->listing());
        $this->assertFalse((new StockAvailability(15, 15, 5))->restockedSince($empty));
        $few = new StockAvailability(15, 5, 5, 10);
        $this->assertTrue($few->restockedSince($empty));
        $this->assertSame('Only 10 left', $few->listing()['label']);
        $this->assertSame('open', $few->alertChange(false));
        $this->assertNull($few->alertChange(true));
        $this->assertSame('clear', (new StockAvailability(15, 5, 5))->alertChange(true));
        $this->assertSame('In Stock', (new StockAvailability(15, 4, 5))->listing()['label']);
        $this->assertSame((new StockAvailability(3, 1, 5))->listing(), (new StockAvailability(2, 0, 5))->listing());
        $archived = new StockAvailability(40, 0, 2, published: false);
        $this->assertNull($archived->listing());
        $this->assertFalse($archived->restockedSince($empty));
    }

    public function test_rejects_adjustment_below_reservations(): void
    {
        $this->expectException(\DomainException::class);
        new StockAvailability(1, 2, 5);
    }
}
