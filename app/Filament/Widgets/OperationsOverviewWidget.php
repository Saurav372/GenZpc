<?php

namespace App\Filament\Widgets;

use App\StaffAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class OperationsOverviewWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        $staff = auth('staff')->user();
        if (! $staff) {
            return false;
        }
        $access = app(StaffAccess::class);

        return $access->allows($staff, 'orders.view', ['manager_id' => $staff->id])
            || $access->allows($staff, 'orders.view', ['projection' => 'packing'])
            || $access->allows($staff, 'orders.view', ['projection' => 'support'])
            || $access->allows($staff, 'quotes.verify')
            || $access->allows($staff, 'sales.view');
    }

    protected function getStats(): array
    {
        abort_unless(static::canView(), 403);
        $staff = auth('staff')->user();
        $access = app(StaffAccess::class);
        $stats = [];

        if ($access->allows($staff, 'quotes.verify') || $access->allows($staff, 'builds.verify')) {
            $stats[] = Stat::make('Pending build quotes', DB::table('build_records')->where('kind', 'quote')->where('status', 'pending')->count());
        }
        if ($access->allows($staff, 'sales.view')) {
            $stats[] = Stat::make('New sales enquiries', DB::table('build_inquiries')->whereNull('handled_at')->count());
        }
        if ($access->allows($staff, 'orders.view', ['manager_id' => $staff->id]) || $access->allows($staff, 'orders.view', ['projection' => 'packing'])) {
            $stats[] = Stat::make('Orders awaiting stock', DB::table('waiting_orders')->where('status', 'WAITING')->count());
            $stats[] = Stat::make('Cancellation holds', DB::table('orders')->where('cancellation_hold', true)->count())
                ->color('warning');
        }
        if ($access->allows($staff, 'support.view') || $access->allows($staff, 'support.view', ['manager_id' => $staff->id])) {
            $stats[] = Stat::make('Open support tickets', DB::table('support_tickets')->whereIn('status', ['OPEN', 'INVESTIGATING', 'REOPENED'])->count());
        }

        return $stats;
    }
}
