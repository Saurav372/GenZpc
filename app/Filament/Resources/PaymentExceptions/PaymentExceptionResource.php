<?php

namespace App\Filament\Resources\PaymentExceptions;

use App\Filament\Resources\PaymentExceptions\Pages\ManagePaymentExceptions;
use App\Filament\StaffResource;
use App\Models\PaymentException;
use App\OrderWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PaymentExceptionResource extends StaffResource
{
    protected static ?string $model = PaymentException::class;

    protected static string|UnitEnum|null $navigationGroup = 'Orders & Fulfilment';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function canViewAny(): bool
    {
        return static::allowsAny('orders.view', ['all', 'billing']) || static::allows('refund.confirm');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('order');
        if (static::hasOnlyManagedScope('orders.view')) {
            $query->whereHas('order', fn (Builder $q) => $q->where('manager_id', static::staff()?->id));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('order.reference')->label('Order')->searchable(),
            TextColumn::make('kind')->badge(),
            TextColumn::make('expected_paise')->label('Expected')->money('INR', divideBy: 100),
            TextColumn::make('received_paise')->label('Received')->money('INR', divideBy: 100),
            TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'RESOLVED' ? 'success' : 'danger'),
            TextColumn::make('created_at')->dateTime(),
        ])->recordActions([
            Action::make('resolve')->label('Resolve')
                ->visible(fn (PaymentException $p) => $p->status === 'OPEN' && static::allows('orders.revise', ['manager_id' => $p->order?->manager_id]))
                ->schema([Textarea::make('resolution_note')->required()->maxLength(500)])
                ->action(fn (PaymentException $p, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->resolvePaymentException(static::staff(), $p->id, $d['resolution_note']), 'Exception resolved')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePaymentExceptions::route('/')];
    }
}
