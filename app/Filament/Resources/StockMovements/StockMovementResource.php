<?php

namespace App\Filament\Resources\StockMovements;

use App\Filament\Resources\StockMovements\Pages\ManageStockMovements;
use App\Filament\StaffResource;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class StockMovementResource extends StaffResource
{
    protected static ?string $model = StockMovement::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue & Stock';

    protected static ?string $pluralModelLabel = 'Stock Ledger';

    protected static ?string $modelLabel = 'Stock Movement';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsUpDown;

    public static function canViewAny(): bool
    {
        return static::allows('stock.view');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('variant.genzpc_sku')->label('SKU')->searchable(),
            TextColumn::make('before_qty')->label('Before'),
            TextColumn::make('delta')->badge()->color(fn (int $state) => $state >= 0 ? 'success' : 'danger'),
            TextColumn::make('after_qty')->label('After'),
            TextColumn::make('reason')->searchable()->wrap(),
            TextColumn::make('actor.display_name')->label('Staff'),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageStockMovements::route('/')];
    }
}
