<?php

namespace App\Filament\Resources\AuditEvents;

use App\Filament\Resources\AuditEvents\Pages\ManageAuditEvents;
use App\Filament\StaffResource;
use App\Models\AuditEvent;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AuditEventResource extends StaffResource
{
    protected static ?string $model = AuditEvent::class;

    protected static string|UnitEnum|null $navigationGroup = 'Staff & Governance';

    protected static ?string $pluralModelLabel = 'Security Audit Log';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    public static function canViewAny(): bool
    {
        return static::allows('audit.security');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('action')->badge()->searchable(),
            TextColumn::make('subject_kind')->badge(),
            TextColumn::make('subject_key')->searchable(),
            TextColumn::make('actor.display_name')->label('Actor')->placeholder('System'),
            TextColumn::make('correlation')->limit(12),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAuditEvents::route('/')];
    }
}
