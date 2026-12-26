<?php

namespace App\Filament\Resources\NotificationRecords;

use App\Filament\Resources\NotificationRecords\Pages\ManageNotificationRecords;
use App\Filament\StaffResource;
use App\Models\NotificationRecord;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NotificationRecordResource extends StaffResource
{
    protected static ?string $model = NotificationRecord::class;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Marketing';

    protected static ?string $pluralModelLabel = 'Notification Deliveries';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    public static function canViewAny(): bool
    {
        return static::allowsAny('messages.resend', ['all', 'support']);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('reference')->searchable()->copyable(),
            TextColumn::make('channel')->badge(),
            TextColumn::make('template_code')->searchable(),
            TextColumn::make('order.reference')->label('Order')->placeholder('-'),
            TextColumn::make('recipient_masked')->label('Recipient'),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'SENT' => 'success', 'FAILED' => 'danger', default => 'warning',
            }),
            TextColumn::make('attempts'),
            TextColumn::make('created_at')->dateTime(),
        ])->recordActions([
            Action::make('resend')->label('Queue resend')->requiresConfirmation()
                ->visible(fn (NotificationRecord $n) => static::allows('messages.resend', $n->order ? ['manager_id' => $n->order->manager_id, 'projection' => 'support'] : ['projection' => 'support']))
                ->action(fn (NotificationRecord $n, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->resendNotification(static::staff(), $n->id), 'Resend queued')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotificationRecords::route('/')];
    }
}
