<?php

namespace App\Filament\Resources\OrderCancellations;

use App\Filament\Resources\OrderCancellations\Pages\ManageOrderCancellations;
use App\Filament\StaffResource;
use App\Models\OrderCancellationRequest;
use App\OrderWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class OrderCancellationResource extends StaffResource
{
    protected static ?string $model = OrderCancellationRequest::class;

    protected static string|UnitEnum|null $navigationGroup = 'Orders & Fulfilment';

    protected static ?string $pluralModelLabel = 'Pre-Dispatch Cancellations';

    protected static ?string $modelLabel = 'Cancellation Request';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    public static function canViewAny(): bool
    {
        return static::allowsAny('cancellation.view', ['all', 'hold', 'readonly']);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('order.reference')->label('Order')->searchable()->description(fn (OrderCancellationRequest $r) => $r->order?->cancellation_hold ? 'DO NOT PACK - HOLD ACTIVE' : null),
            TextColumn::make('reason_code')->badge(),
            TextColumn::make('stage_at_request')->label('Stage'),
            TextColumn::make('max_deduction_paise')->label('Max deduction')->money('INR', divideBy: 100),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'APPROVED' => 'success', 'REJECTED' => 'danger', default => 'warning',
            }),
            TextColumn::make('cancellation.refund.status')->label('Refund status')->badge()->placeholder('-'),
            TextColumn::make('cancellation.net_refund_paise')->label('Net refund')->money('INR', divideBy: 100)->placeholder('-'),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->recordActions([
            Action::make('approve')->label('Approve')->color('success')
                ->visible(fn (OrderCancellationRequest $r) => $r->status === 'PENDING' && (static::allows('cancellation.approve') || static::allows('cancellation.override')))
                ->fillForm(fn (OrderCancellationRequest $r) => ['version' => $r->version, 'deduction_inr' => '0.00'])
                ->schema([
                    Hidden::make('version'),
                    TextInput::make('deduction_inr')->label('Deduction (₹, capped by stage)')->numeric()->minValue(0)->required(),
                    Textarea::make('decision_note')->required()->maxLength(500),
                ])
                ->action(fn (OrderCancellationRequest $r, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->approveCancellation(static::staff(), $r->id, (int) round(((float) $d['deduction_inr']) * 100), $d['decision_note'], (int) $d['version']), 'Cancellation approved')),
            Action::make('reject')->label('Reject')->color('danger')
                ->visible(fn (OrderCancellationRequest $r) => $r->status === 'PENDING' && static::allows('cancellation.reject'))
                ->fillForm(fn (OrderCancellationRequest $r) => ['version' => $r->version])
                ->schema([Hidden::make('version'), Textarea::make('decision_note')->required()->maxLength(500)])
                ->action(fn (OrderCancellationRequest $r, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->rejectCancellation(static::staff(), $r->id, $d['decision_note'], (int) $d['version']), 'Cancellation rejected & prior state restored')),
            Action::make('confirmRefund')->label('Confirm offline refund')->color('warning')
                ->visible(fn (OrderCancellationRequest $r) => $r->status === 'APPROVED' && in_array($r->cancellation?->refund?->status, ['PENDING', 'PROCESSING'], true) && static::allows('refund.confirm'))
                ->fillForm(fn (OrderCancellationRequest $r) => ['refund_version' => $r->cancellation->refund->version])
                ->schema([
                    Hidden::make('refund_version'),
                    Select::make('offline_method')->options([
                        'BANK_TRANSFER' => 'Bank transfer (NEFT/IMPS)',
                        'UPI' => 'UPI transfer',
                        'GATEWAY_PORTAL' => 'Gateway dashboard refund',
                        'CASH_DESK' => 'Nehru Place desk refund',
                    ])->required(),
                    TextInput::make('external_reference')->label('UTR / Refund Ref')->required()->maxLength(120),
                ])
                ->action(fn (OrderCancellationRequest $r, array $d, Action $a) => static::runAction($a, fn () => app(OrderWorkflow::class)->confirmOfflineRefund(static::staff(), $r->cancellation->refund->id, $d['offline_method'], $d['external_reference'], (int) $d['refund_version']), 'Offline refund confirmed & promo restored')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOrderCancellations::route('/')];
    }
}
