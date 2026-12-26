<?php

namespace App\Filament\Resources\WebhookEvents;

use App\Filament\Resources\WebhookEvents\Pages\ManageWebhookEvents;
use App\Filament\StaffResource;
use App\Models\WebhookEvent;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WebhookEventResource extends StaffResource
{
    protected static ?string $model = WebhookEvent::class;

    protected static string|UnitEnum|null $navigationGroup = 'Staff & Governance';

    protected static ?string $pluralModelLabel = 'Webhook Events';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    public static function canViewAny(): bool
    {
        return static::allows('audit.security') || static::allows('providers.manage');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('kind')->badge()->searchable(),
            TextColumn::make('state')->badge(),
            TextColumn::make('external_key')->limit(16)->searchable(),
            TextColumn::make('received_at')->dateTime()->sortable(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWebhookEvents::route('/')];
    }
}
