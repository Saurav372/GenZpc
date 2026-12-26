<?php

namespace App\Filament\Resources\Promotions;

use App\Filament\Resources\Promotions\Pages\ManagePromotions;
use App\Filament\StaffResource;
use App\Models\Promotion;
use App\Models\Variant;
use App\PromotionEngine;
use App\SettingVersionStore;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromotionResource extends StaffResource
{
    protected static ?string $model = Promotion::class;

    protected static string|UnitEnum|null $navigationGroup = 'Promotions & Shipping';

    protected static ?string $pluralModelLabel = 'Promotions & Bundles';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    public static function canViewAny(): bool
    {
        return static::allows('promotions.create')
            || static::allows('promotions.edit')
            || static::allows('bundles.edit')
            || static::allows('promotions.policy');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('code')->placeholder('AUTO')->searchable()->sortable(),
            TextColumn::make('name')->searchable()->wrap(),
            TextColumn::make('kind')->badge(),
            TextColumn::make('discount_type')->description(fn (Promotion $p) => $p->discount_type === 'PERCENTAGE' ? ($p->discount_value / 100).'%' : '₹'.number_format($p->discount_value / 100, 2)),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'ACTIVE' => 'success', 'SUSPENDED' => 'danger', 'ENDED' => 'gray', default => 'warning',
            })->description(fn (Promotion $p) => $p->suspend_reason),
            TextColumn::make('times_used')->label('Used'),
            IconColumn::make('exclude_from_coupons')->label('No coupon')->boolean(),
        ])->headerActions([
            Action::make('createPromo')->label('New offer / bundle')
                ->visible(fn () => static::allows('promotions.create') || static::allows('bundles.edit'))
                ->schema(static::formFields(true))
                ->action(function (array $data, Action $action): void {
                    $bundleItems = $data['bundle_items'] ?? [];
                    unset($data['bundle_items']);
                    static::runAction($action, fn () => app(PromotionEngine::class)->savePromotion(static::staff(), null, $data, $bundleItems, 0));
                }),
            Action::make('policy')->label('Stacking policy')->color('gray')
                ->visible(fn () => static::allows('promotions.policy'))
                ->fillForm(function (): array {
                    $row = app(SettingVersionStore::class)->effective('promotions', 'policy', now());

                    return [
                        'version' => $row['version'] ?? 0,
                        'allow_stacking' => (bool) ($row['value']['allow_stacking'] ?? false),
                        'max_coupon_discount_percent' => (int) ($row['value']['max_coupon_discount_percent'] ?? 40),
                    ];
                })
                ->schema([
                    Hidden::make('version'),
                    Toggle::make('allow_stacking')->label('Allow promo stacking'),
                    TextInput::make('max_coupon_discount_percent')->integer()->minValue(1)->maxValue(90)->required(),
                ])
                ->action(fn (array $d, Action $a) => static::runAction($a, fn () => app(PromotionEngine::class)->updatePolicy(static::staff(), (bool) $d['allow_stacking'], (int) $d['max_coupon_discount_percent'], (int) $d['version']), 'Policy updated')),
        ])->recordActions([
            Action::make('editPromo')->label('Edit')
                ->visible(fn (Promotion $p) => $p->kind === 'BUNDLE' ? static::allows('bundles.edit') : static::allows('promotions.edit'))
                ->fillForm(fn (Promotion $p) => $p->only(['code', 'name', 'kind', 'discount_type', 'discount_value', 'min_order_paise', 'max_discount_paise', 'usage_limit', 'per_customer_limit', 'stackable', 'exclude_from_coupons', 'version']) + [
                    'bundle_items' => $p->bundleItems()->get(['variant_id', 'quantity'])->toArray(),
                ])
                ->schema(static::formFields(false))
                ->action(function (Promotion $p, array $data, Action $action): void {
                    $bundleItems = $data['bundle_items'] ?? [];
                    unset($data['bundle_items']);
                    static::runAction($action, fn () => app(PromotionEngine::class)->savePromotion(static::staff(), $p->id, $data, $bundleItems, (int) $data['version']));
                }),
            Action::make('activate')->label('Activate')->requiresConfirmation()
                ->visible(fn (Promotion $p) => $p->status !== 'ACTIVE' && ($p->kind === 'BUNDLE' ? static::allows('bundles.edit') : static::allows('promotions.edit')))
                ->action(fn (Promotion $p, Action $a) => static::runAction($a, fn () => app(PromotionEngine::class)->setStatus(static::staff(), $p->id, 'ACTIVE', null, $p->version), 'Status updated')),
            Action::make('suspend')->label('Suspend')->color('danger')
                ->visible(fn (Promotion $p) => $p->status === 'ACTIVE' && ($p->kind === 'BUNDLE' ? static::allows('bundles.edit') : static::allows('promotions.edit')))
                ->schema([TextInput::make('reason')->required()->maxLength(180)])
                ->action(fn (Promotion $p, array $d, Action $a) => static::runAction($a, fn () => app(PromotionEngine::class)->setStatus(static::staff(), $p->id, 'SUSPENDED', $d['reason'], $p->version), 'Suspended')),
        ]);
    }

    private static function formFields(bool $create): array
    {
        return [
            ...($create ? [] : [Hidden::make('version')]),
            Select::make('kind')->options(['COUPON' => 'Coupon', 'AUTO_OFFER' => 'Auto Offer', 'BUNDLE' => 'Bundle'])->required(),
            TextInput::make('code')->maxLength(48)->helperText('Optional for auto offers'),
            TextInput::make('name')->required()->maxLength(140),
            Select::make('discount_type')->options([
                'PERCENTAGE' => 'Percentage (basis points, e.g. 1000 = 10%)',
                'FLAT_AMOUNT' => 'Flat amount (paise)',
                'FIXED_PRICE' => 'Bundle fixed price (paise)',
            ])->required(),
            TextInput::make('discount_value')->integer()->minValue(1)->required(),
            TextInput::make('usage_limit')->integer()->minValue(1),
            TextInput::make('per_customer_limit')->integer()->default(1)->minValue(1),
            Toggle::make('exclude_from_coupons')->label('Exclude bundles from coupon stacking')->default(true),
            Repeater::make('bundle_items')->label('Bundle components (for bundles)')
                ->schema([
                    Select::make('variant_id')->options(fn () => Variant::orderBy('genzpc_sku')->limit(200)->pluck('genzpc_sku', 'id'))->required(),
                    TextInput::make('quantity')->integer()->default(1)->minValue(1)->required(),
                ])->columns(2),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromotions::route('/')];
    }
}
