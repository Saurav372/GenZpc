<?php

namespace App\Filament\Resources\ExportJobs;

use App\AdminExportService;
use App\Filament\Resources\ExportJobs\Pages\ManageExportJobs;
use App\Filament\StaffResource;
use App\Models\ExportJob;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ExportJobResource extends StaffResource
{
    protected static ?string $model = ExportJob::class;

    protected static string|UnitEnum|null $navigationGroup = 'Data & Accounting';

    protected static ?string $pluralModelLabel = 'Exports & Accountant Workbook';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    public static function canViewAny(): bool
    {
        return static::allowsAny('export.workbook', ['all'])
            || static::allowsAny('export.business', ['all', 'business'])
            || static::allows('export.complete');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('reference')->searchable()->copyable(),
            TextColumn::make('scope')->badge()->color(fn (string $state) => match ($state) {
                'COMPLETE' => 'danger', 'BUSINESS' => 'warning', default => 'info',
            }),
            TextColumn::make('format'),
            TextColumn::make('row_count')->label('Rows'),
            TextColumn::make('manifest_sha256')->label('SHA-256')->limit(16)->copyable(),
            TextColumn::make('requester.display_name')->label('Requested by'),
            TextColumn::make('expires_at')->dateTime(),
        ])->headerActions([
            Action::make('accountantWorkbook')->label('Accountant 4-sheet (.xlsx)')
                ->visible(fn () => static::allowsAny('export.workbook', ['all']))
                ->fillForm(['from' => now()->subDays(30)->toDateString(), 'to' => now()->toDateString()])
                ->schema([
                    DatePicker::make('from')->label('From date')->required(),
                    DatePicker::make('to')->label('To date (max 3 months)')->required(),
                ])
                ->action(fn (array $d, Action $a) => static::runAction($a, fn () => app(AdminExportService::class)->generateAccountantWorkbook(static::staff(), $d['from'], $d['to']), '4-sheet XLSX workbook generated')),
            Action::make('businessExport')->label('Business export')->color('warning')->requiresConfirmation()
                ->visible(fn () => static::allows('export.business', ['projection' => 'business']))
                ->action(fn (Action $a) => static::runAction($a, fn () => app(AdminExportService::class)->generateBusinessExport(static::staff()), 'Business export generated')),
            Action::make('completeExport')->label('Complete export (SA)')->color('danger')->requiresConfirmation()
                ->visible(fn () => static::allows('export.complete'))
                ->action(fn (Action $a) => static::runAction($a, fn () => app(AdminExportService::class)->generateCompleteExport(static::staff(), static::recentMfaAt()), 'Complete export ready')),
        ])->recordActions([
            Action::make('download')->label('Download')
                ->url(fn (ExportJob $job) => url('/staff/exports/'.$job->reference), shouldOpenInNewTab: true),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageExportJobs::route('/')];
    }
}
