<?php

namespace App;

use DomainException;

/** Use a final reservation snapshot, including priority orders, before publishing changes. */
final readonly class StockAvailability
{
    private int $available;

    private int $alertThreshold;

    public function __construct(int $physical, int $reserved, int $globalAlert, ?int $skuAlert = null, private int $displayThreshold = 10, private bool $published = true)
    {
        if (min($physical, $reserved, $globalAlert, $skuAlert ?? 0, $displayThreshold) < 0 || $reserved > $physical) {
            throw new DomainException('Invalid inventory snapshot');
        }
        $this->available = $physical - $reserved;
        $this->alertThreshold = $skuAlert ?? $globalAlert;
    }

    public function alertChange(bool $open): ?string
    {
        $low = $this->available <= $this->alertThreshold;

        return $low === $open ? null : ($low ? 'open' : 'clear');
    }

    public function restockedSince(self $previous): bool
    {
        return $previous->published && $this->published && $previous->available === 0 && $this->available > 0;
    }

    /** @return array{label:string,availability:string,purchasable:bool}|null */
    public function listing(): ?array
    {
        if (! $this->published) {
            return null;
        }
        $label = match (true) {
            $this->available === 0 => 'Out of Stock',
            $this->available <= $this->displayThreshold => "Only {$this->available} left",
            default => 'In Stock',
        };

        return ['label' => $label, 'availability' => $this->available > 0 ? 'in_stock' : 'out_of_stock', 'purchasable' => $this->available > 0];
    }
}
