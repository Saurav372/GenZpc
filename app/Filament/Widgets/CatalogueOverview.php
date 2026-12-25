<?php

namespace App\Filament\Widgets;

use App\Catalogue;
use App\Filament\Resources\Variants\VariantResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class CatalogueOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return VariantResource::canViewAny();
    }

    protected function getStats(): array
    {
        abort_unless(static::canView(), 403);

        return [
            Stat::make('Published variants', app(Catalogue::class)->query()->count())->url(VariantResource::getUrl()),
            Stat::make('Draft variants', DB::table('variants')->where('status', 'draft')->count()),
            Stat::make('Low stock alerts', DB::table('low_stock_alerts')->whereNull('cleared_at')->count()),
        ];
    }
}
