<?php

namespace App\Filament\Resources\OrderCancellations\Pages;

use App\Filament\Resources\OrderCancellations\OrderCancellationResource;
use Filament\Resources\Pages\ManageRecords;

class ManageOrderCancellations extends ManageRecords
{
    protected static string $resource = OrderCancellationResource::class;
}
