<?php

namespace App\Filament\Resources\ExportAuditLogs;

use App\Filament\Resources\ExportAuditLogs\Pages\ManageExportAuditLogs;
use App\Filament\StaffResource;
use App\Models\ExportAuditLog;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ExportAuditLogResource extends StaffResource
{
    protected static ?string $model = ExportAuditLog::class;

    protected static string|UnitEnum|null $navigationGroup = 'Data & Accounting';

    protected static ?string $pluralModelLabel = 'Export Audit Log';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function canViewAny(): bool
    {
        return static::allowsAny('export.audit', ['all', 'business']) || static::allows('audit.security');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('created_at')->dateTime()->sortable(),
            TextColumn::make('scope')->badge()->searchable(),
            TextColumn::make('action')->badge(),
            TextColumn::make('actor.display_name')->label('Actor')->searchable(),
            TextColumn::make('manifest_sha256')->label('SHA-256')->limit(16),
            TextColumn::make('reason')->placeholder('-'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExportAuditLogs::route('/')];
    }
}
