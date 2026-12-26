<?php

namespace App\Filament\Resources\WaitingOrders;

use App\Filament\Resources\WaitingOrders\Pages\ManageWaitingOrders;
use App\Filament\StaffResource;
use App\Models\WaitingOrder;
use App\OrderWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class WaitingOrderResource extends StaffResource
{
    protected static ?string $model = WaitingOrder::class;

    protected static string|UnitEnum|null $navigationGroup = 'Orders & Fulfilment';

    protected static ?string $pluralModelLabel = 'Awaiting Stock Queue';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function canViewAny(): bool
    {
        return static::allowsAny('waiting.manage', ['all']) || static::allowsAny('orders.view', ['all', 'packing']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['order', 'variant']);
        if (static::hasOnlyManagedScope('waiting.manage')) {
            $query->whereHas('order', fn (Builder $q) => $q->where('manager_id', static::staff()?->id));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('priority_rank', 'asc')->columns([
            TextColumn::make('priority_rank')->label('Priority')->sortable(),
            TextColumn::make('order.reference')->label('Order')->searchable(),
            TextColumn::make('variant.genzpc_sku')->label('SKU')->placeholder('Mixed'),
            TextColumn::make('needed_qty')->label('Needed'),
            TextColumn::make('allocated_qty')->label('Allocated'),
            TextColumn::make('customer_choice')->badge(),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'ALLOCATED' => 'success', 'CANCELLED' => 'danger', default => 'warning',
            }),
            TextColumn::make('wait_until')->dateTime(),
        ])->recordActions([
            Action::make('allocate')->label('Allocate stock')->requiresConfirmation()
                ->visible(fn (WaitingOrder $w) => $w->status === 'WAITING' && static::allows('waiting.manage', ['manager_id' => $w->order?->manager_id]))
                ->action(fn (WaitingOrder $w, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->allocateWaitingQueue(static::staff(), $w->id), 'Allocation processed')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWaitingOrders::route('/')];
    }
}
