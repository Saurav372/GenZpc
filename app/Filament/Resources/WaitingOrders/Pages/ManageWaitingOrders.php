<?php

namespace App\Filament\Resources\WaitingOrders\Pages;

use App\Filament\Resources\WaitingOrders\WaitingOrderResource;
use Filament\Resources\Pages\ManageRecords;

class ManageWaitingOrders extends ManageRecords
{
    protected static string $resource = WaitingOrderResource::class;
}
