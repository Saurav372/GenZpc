<?php

namespace App;

interface ShippingGateway
{
    /** @return array{serviceable:?bool,estimatedDate:?string} */
    public function serviceability(string $pin, string $packageReference): array;

    public function tracking(string $courier, string $trackingReference): array;
}
