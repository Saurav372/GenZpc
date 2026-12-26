<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Filament\StaffResource;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\User;
use App\Models\Variant;
use App\OrderWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrderResource extends StaffResource
{
    protected static ?string $model = Order::class;

    protected static string|UnitEnum|null $navigationGroup = 'Orders & Fulfilment';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    public static function canViewAny(): bool
    {
        return static::allowsAny('orders.view', ['all', 'packing', 'billing', 'support', 'sales', 'product']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['manager', 'tallyReferences', 'shipments']);
        if (static::hasOnlyManagedScope('orders.view')) {
            $query->where('manager_id', static::staff()?->id);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        $packingOnly = ! static::allowsAny('orders.view', ['all', 'billing', 'support', 'sales']) && ! static::hasOnlyManagedScope('orders.view');

        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('reference')->searchable()->sortable(),
            TextColumn::make('checkout_group')->label('Group')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('fulfilment_mode')->label('Mode')->badge(),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'DELIVERED', 'PICKED_UP' => 'success',
                'CANCELLED' => 'danger',
                'AWAITING_STOCK', 'PAYMENT_REVIEW' => 'warning',
                default => 'info',
            }),
            IconColumn::make('cancellation_hold')->label('Hold')->boolean()->trueColor('danger'),
            TextColumn::make('payment_status')->label('Payment')->badge()->hidden($packingOnly),
            TextColumn::make('total_paise')->label('Total')->money('INR', divideBy: 100)->hidden($packingOnly),
            TextColumn::make('balance_paise')->label('Due')->money('INR', divideBy: 100)->hidden($packingOnly),
            TextColumn::make('manager.display_name')->label('Manager')->placeholder('Unassigned'),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options([
                'CONFIRMED' => 'Confirmed',
                'AWAITING_STOCK' => 'Awaiting stock',
                'PAYMENT_REVIEW' => 'Payment review',
                'PACKING' => 'Packing',
                'READY_FOR_PICKUP' => 'Ready for pickup',
                'DISPATCHED' => 'Dispatched',
                'DELIVERED' => 'Delivered',
                'PICKED_UP' => 'Picked up',
                'CANCELLED' => 'Cancelled',
            ]),
            Filter::make('cancellation_hold')->label('Cancellation hold')->query(fn (Builder $q) => $q->where('cancellation_hold', true)),
        ])->headerActions([
            Action::make('createOrder')->label('Create order')
                ->visible(fn () => static::allows('orders.create') || static::hasOnlyManagedScope('orders.create'))
                ->schema([
                    Select::make('customer_id')->label('Customer')->options(fn () => User::orderBy('name')->limit(100)->pluck('name', 'id'))->searchable()->required(),
                    Select::make('fulfilment_mode')->options(['DELIVERY' => 'Delivery', 'PICKUP' => 'Nehru Place Pickup'])->required(),
                    Select::make('manager_id')->label('Order Manager')->options(fn () => AdminUser::where('status', 'active')->pluck('display_name', 'id')),
                    Repeater::make('items')->schema([
                        Select::make('variant_id')->label('Variant')->options(fn () => Variant::orderBy('genzpc_sku')->limit(200)->pluck('genzpc_sku', 'id'))->required(),
                        TextInput::make('quantity')->integer()->minValue(1)->default(1)->required(),
                    ])->columns(2)->minItems(1)->required(),
                    TextInput::make('shipping_inr')->label('Shipping (₹)')->numeric()->default(0)->minValue(0),
                    TextInput::make('paid_inr')->label('Paid now (₹)')->numeric()->minValue(0),
                    TextInput::make('gateway_code')->label('Online gateway (No COD)')->default('razorpay')->required(),
                ])
                ->action(function (array $data, Action $action): void {
                    $data['shipping_paise'] = (int) round(((float) ($data['shipping_inr'] ?? 0)) * 100);
                    if (isset($data['paid_inr']) && $data['paid_inr'] !== '') {
                        $data['paid_paise'] = (int) round(((float) $data['paid_inr']) * 100);
                    }
                    static::runAction($action, fn () => app(OrderWorkflow::class)->createOrder(static::staff(), $data), 'Order created');
                }),
        ])->recordActions([
            ActionGroup::make([
                Action::make('assignManager')->label('Assign manager')
                    ->visible(fn (Order $o) => static::allows('orders.revise', ['manager_id' => $o->manager_id]))
                    ->fillForm(fn (Order $o) => ['manager_id' => $o->manager_id, 'version' => $o->version])
                    ->schema([
                        Hidden::make('version'),
                        Select::make('manager_id')->options(fn () => AdminUser::where('status', 'active')->pluck('display_name', 'id'))->required(),
                    ])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->assignManager(static::staff(), $o->id, (int) $d['manager_id'], (int) $d['version']))),
                Action::make('packOrder')->label('Pack full order')
                    ->visible(fn (Order $o) => ! $o->cancellation_hold && in_array($o->status, ['CONFIRMED', 'PACKING'], true) && (static::allows('orders.pack', ['manager_id' => $o->manager_id]) || static::allows('orders.pack', ['projection' => 'packing'])))
                    ->fillForm(fn (Order $o) => ['version' => $o->version])
                    ->schema([Hidden::make('version'), TextInput::make('carrier')->default('GenZpc Express')->required()])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->packOrder(static::staff(), $o->id, $d['carrier'], (int) $d['version']), 'Packed')),
                Action::make('recordSerial')->label('Record serial')
                    ->visible(fn (Order $o) => static::allows('orders.pack', ['manager_id' => $o->manager_id]) || static::allows('orders.pack', ['projection' => 'packing']))
                    ->schema([
                        Select::make('variant_id')->label('Item SKU')->options(fn (Order $o) => $o->items()->pluck('sku', 'variant_id'))->required(),
                        TextInput::make('serial_number')->required()->maxLength(120),
                    ])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->recordSerial(static::staff(), $o->id, (int) $d['variant_id'], $d['serial_number']), 'Serial recorded')),
                Action::make('dispatchOrder')->label('Dispatch full order')
                    ->visible(fn (Order $o) => ! $o->cancellation_hold && $o->fulfilment_mode === 'DELIVERY' && in_array($o->status, ['CONFIRMED', 'PACKING'], true) && (static::allows('orders.dispatch', ['manager_id' => $o->manager_id]) || static::allows('orders.dispatch', ['projection' => 'packing'])))
                    ->fillForm(fn (Order $o) => ['version' => $o->version])
                    ->schema([
                        Hidden::make('version'),
                        TextInput::make('carrier')->required()->maxLength(64),
                        TextInput::make('awb_number')->label('AWB number')->required()->maxLength(120),
                        TextInput::make('tracking_url')->maxLength(255),
                    ])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->dispatchOrder(static::staff(), $o->id, $d['carrier'], $d['awb_number'], $d['tracking_url'] ?? null, (int) $d['version']), 'Dispatched')),
                Action::make('markDelivered')->label('Mark delivered')->requiresConfirmation()
                    ->visible(fn (Order $o) => $o->status === 'DISPATCHED' && (static::allows('orders.dispatch', ['manager_id' => $o->manager_id]) || static::allows('orders.dispatch', ['projection' => 'packing'])))
                    ->action(fn (Order $o, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->markDelivered(static::staff(), $o->id, $o->version), 'Delivered')),
                Action::make('pickupPayment')->label('Record pickup balance')
                    ->visible(fn (Order $o) => ! $o->cancellation_hold && $o->fulfilment_mode === 'PICKUP' && $o->balance_paise > 0 && static::allows('pickup.payment', ['manager_id' => $o->manager_id]))
                    ->fillForm(fn (Order $o) => ['version' => $o->version, 'amount_inr' => number_format($o->balance_paise / 100, 2, '.', '')])
                    ->schema([
                        Hidden::make('version'),
                        TextInput::make('amount_inr')->label('Amount (₹)')->numeric()->minValue(0.01)->required(),
                        TextInput::make('reference')->required()->maxLength(120),
                    ])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->recordPickupPayment(static::staff(), $o->id, (int) round(((float) $d['amount_inr']) * 100), $d['reference'], (int) $d['version']), 'Payment recorded')),
                Action::make('pickupHandover')->label('Complete pickup handover')->requiresConfirmation()
                    ->visible(fn (Order $o) => ! $o->cancellation_hold && $o->fulfilment_mode === 'PICKUP' && $o->payment_status === 'PAID' && $o->status !== 'PICKED_UP' && $o->status !== 'CANCELLED' && static::allows('pickup.handover', ['manager_id' => $o->manager_id]))
                    ->action(fn (Order $o, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->handoverPickup(static::staff(), $o->id, $o->version), 'Handed over')),
                Action::make('tallyRef')->label('Record Tally voucher')
                    ->visible(fn () => static::allows('accounting.references'))
                    ->schema([
                        TextInput::make('voucher_number')->required()->maxLength(80),
                        DatePicker::make('voucher_date'),
                        TextInput::make('notes')->maxLength(255),
                    ])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->recordTallyReference(static::staff(), $o->id, $d['voucher_number'], $d['voucher_date'] ?? null, $d['notes'] ?? null), 'Tally reference saved')),
                Action::make('requestCancellation')->label('Pre-dispatch cancellation')->color('danger')
                    ->visible(fn (Order $o) => ! $o->cancellation_hold && ! in_array($o->status, ['DISPATCHED', 'DELIVERED', 'PICKED_UP', 'CANCELLED'], true) && static::allowsAny('cancellation.view', ['all', 'readonly']))
                    ->schema([
                        Select::make('reason_code')->options([
                            'CUSTOMER_CHANGED_MIND' => 'Customer requested cancellation',
                            'DECLINED_QUOTE_REVISION' => 'Customer declined quote revision (0 fee)',
                            'DECLINED_STOCK_WAIT' => 'Customer declined stock wait (0 fee)',
                            'PAYMENT_REVIEW_CANCEL' => 'Payment review cancellation',
                            'ADMIN_CANCEL' => 'Admin cancellation',
                        ])->required(),
                        Select::make('stage_at_request')->options([
                            'DECLINED_REVISION_OR_WAIT' => 'Declined revision / wait (Max ₹0 deduction)',
                            'EARLY_GATEWAY_ONLY' => 'Early (Max gateway cost)',
                            'AFTER_ASSEMBLY_OR_ALLOCATION' => 'After assembly/allocation (Up to 30% max)',
                        ])->required(),
                        Textarea::make('reason_detail')->maxLength(500),
                    ])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->requestPreDispatchCancellation(static::staff(), $o->id, $d['reason_code'], $d['stage_at_request'], $d['reason_detail'] ?? null), 'Cancellation hold placed: DO NOT PACK')),
                Action::make('addNote')->label('Internal note')
                    ->schema([Textarea::make('body')->required()->maxLength(1000)])
                    ->action(fn (Order $o, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->addNote(static::staff(), $o->id, $d['body']), 'Note added')),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOrders::route('/')];
    }
}
