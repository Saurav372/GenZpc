<?php

namespace App\Filament\Resources\ShippingQuotes;

use App\Filament\Resources\ShippingQuotes\Pages\ManageShippingQuotes;
use App\Filament\StaffResource;
use App\Models\ShippingQuote;
use App\OrderWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ShippingQuoteResource extends StaffResource
{
    protected static ?string $model = ShippingQuote::class;

    protected static string|UnitEnum|null $navigationGroup = 'Promotions & Shipping';

    protected static ?string $pluralModelLabel = 'Manual Freight Confirmations';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    public static function canViewAny(): bool
    {
        return static::allows('shipping.confirm') || static::allows('shipping.global');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('reference')->searchable()->sortable(),
            TextColumn::make('order.reference')->label('Order')->placeholder('Pre-order'),
            TextColumn::make('shipping_class')->badge(),
            TextColumn::make('computed_weight_grams')->label('Weight (g)'),
            TextColumn::make('confirmed_charge_paise')->label('Confirmed charge')->money('INR', divideBy: 100)->placeholder('Pending'),
            TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'CONFIRMED' ? 'success' : 'warning'),
        ])->recordActions([
            Action::make('confirmCharge')->label('Confirm freight')
                ->visible(fn (ShippingQuote $q) => $q->status === 'PENDING_CONFIRMATION' && static::allows('shipping.confirm'))
                ->fillForm(fn (ShippingQuote $q) => ['version' => $q->version, 'charge_inr' => $q->calculated_charge_paise ? number_format($q->calculated_charge_paise / 100, 2, '.', '') : '0.00'])
                ->schema([
                    Hidden::make('version'),
                    TextInput::make('charge_inr')->label('Confirmed shipping (₹)')->numeric()->minValue(0)->required(),
                    Textarea::make('reason')->required()->maxLength(255),
                ])
                ->action(fn (ShippingQuote $q, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->confirmShippingQuote(static::staff(), $q->id, (int) round(((float) $d['charge_inr']) * 100), $d['reason'], (int) $d['version']), 'Shipping confirmed')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageShippingQuotes::route('/')];
    }
}
