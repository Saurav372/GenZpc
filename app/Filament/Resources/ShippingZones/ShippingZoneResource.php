<?php

namespace App\Filament\Resources\ShippingZones;

use App\Filament\Resources\ShippingZones\Pages\ManageShippingZones;
use App\Filament\StaffResource;
use App\Models\ShippingRule;
use App\Models\ShippingZone;
use App\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ShippingZoneResource extends StaffResource
{
    protected static ?string $model = ShippingZone::class;

    protected static string|UnitEnum|null $navigationGroup = 'Promotions & Shipping';

    protected static ?string $pluralModelLabel = 'Shipping Zones & Rates';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    public static function canViewAny(): bool
    {
        return static::allows('shipping.zones')
            || static::allows('shipping.rates')
            || static::allows('shipping.classes')
            || static::allows('shipping.global');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'asc')->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('name')->searchable(),
            TextColumn::make('pincode_prefixes')->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : (string) $state),
            IconColumn::make('pickup_enabled')->label('Pickup')->boolean(),
            IconColumn::make('express_enabled')->label('4-6h NCR')->boolean(),
            IconColumn::make('active')->boolean(),
        ])->headerActions([
            Action::make('createZone')->label('New shipping zone')
                ->visible(fn () => static::allows('shipping.zones') || static::allows('shipping.global'))
                ->schema([
                    TextInput::make('code')->required()->maxLength(48),
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('prefixes')->label('Pincode prefixes (comma-separated)')->required(),
                    TextInput::make('states')->label('States (comma-separated)')->required(),
                    Toggle::make('express_enabled')->label('Express local dispatch'),
                    Toggle::make('pickup_enabled')->label('Store pickup eligible'),
                ])
                ->action(function (array $d, Action $a): void {
                    static::runAction($a, function () use ($d) {
                        $perm = static::allows('shipping.zones') ? 'shipping.zones' : 'shipping.global';

                        return app(StaffAccess::class)->execute(static::staff()->id, $perm, 'shipping_zone:new', [], fn () => ShippingZone::create([
                            'code' => strtoupper(Str::slug($d['code'], '_')),
                            'name' => $d['name'],
                            'pincode_prefixes' => array_values(array_filter(array_map('trim', explode(',', $d['prefixes'])))),
                            'states' => array_values(array_filter(array_map('trim', explode(',', $d['states'])))),
                            'express_enabled' => (bool) ($d['express_enabled'] ?? false),
                            'pickup_enabled' => (bool) ($d['pickup_enabled'] ?? false),
                            'active' => true,
                        ]));
                    });
                }),
        ])->recordActions([
            Action::make('setRule')->label('Class rate')
                ->visible(fn () => static::allows('shipping.rates') || static::allows('shipping.classes') || static::allows('shipping.global'))
                ->schema([
                    Select::make('shipping_class')->options([
                        'STANDARD' => 'Standard',
                        'BULKY_PART' => 'Bulky Part',
                        'FULL_PC' => 'Full PC Rig',
                    ])->required(),
                    TextInput::make('base_inr')->label('Base rate (₹)')->numeric()->default(0)->minValue(0)->required(),
                    TextInput::make('per_kg_inr')->label('Per kg (₹)')->numeric()->default(0)->minValue(0)->required(),
                    TextInput::make('volumetric_divisor')->integer()->default(5000)->minValue(1000)->required(),
                    Toggle::make('free_shipping_enabled')->label('Free shipping rule'),
                    TextInput::make('free_min_inr')->label('Free shipping min (₹)')->numeric()->minValue(0),
                ])
                ->action(function (ShippingZone $z, array $d, Action $a): void {
                    static::runAction($a, function () use ($z, $d) {
                        $perm = static::allows('shipping.rates') ? 'shipping.rates' : (static::allows('shipping.classes') ? 'shipping.classes' : 'shipping.global');

                        return app(StaffAccess::class)->execute(static::staff()->id, $perm, 'shipping_rule:'.$z->id, [], fn () => ShippingRule::updateOrCreate(
                            ['zone_id' => $z->id, 'shipping_class' => $d['shipping_class']],
                            [
                                'base_charge_paise' => (int) round(((float) $d['base_inr']) * 100),
                                'per_kg_paise' => (int) round(((float) $d['per_kg_inr']) * 100),
                                'volumetric_divisor' => (int) $d['volumetric_divisor'],
                                'free_shipping_enabled' => (bool) ($d['free_shipping_enabled'] ?? false),
                                'free_shipping_min_paise' => isset($d['free_min_inr']) && $d['free_min_inr'] !== '' ? (int) round(((float) $d['free_min_inr']) * 100) : null,
                                'active' => true,
                            ]
                        ));
                    });
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageShippingZones::route('/')];
    }
}
