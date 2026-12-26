<?php

namespace App\Filament\Resources\ImportRuns;

use App\AdminImportService;
use App\Filament\Resources\ImportRuns\Pages\ManageImportRuns;
use App\Filament\StaffResource;
use App\Models\ImportRun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ImportRunResource extends StaffResource
{
    protected static ?string $model = ImportRun::class;

    protected static string|UnitEnum|null $navigationGroup = 'Data & Accounting';

    protected static ?string $pluralModelLabel = 'Controlled Imports';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    public static function canViewAny(): bool
    {
        return static::allows('stock.import')
            || static::allows('import.prices')
            || static::allows('import.catalogue')
            || static::allows('import.rollback');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('kind')->badge(),
            TextColumn::make('filename')->searchable(),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'COMMITTED' => 'success', 'ROLLED_BACK' => 'warning', 'FAILED' => 'danger', default => 'info',
            }),
            TextColumn::make('row_count')->label('Rows'),
            TextColumn::make('applied_count')->label('Applied'),
            TextColumn::make('conflict_count')->label('Conflicts'),
            TextColumn::make('actor.display_name')->label('Operator'),
            TextColumn::make('created_at')->dateTime(),
        ])->headerActions([
            Action::make('previewImport')->label('Preview CSV / JSON batch')
                ->visible(fn () => static::allows('stock.import') || static::allows('import.prices') || static::allows('import.catalogue'))
                ->schema([
                    Select::make('kind')->options(fn () => array_filter([
                        'STOCK' => static::allows('stock.import') ? 'Stock balance update' : null,
                        'PRICES' => static::allows('import.prices') ? 'Prices & GST update' : null,
                        'CATALOGUE' => static::allows('import.catalogue') ? 'Catalogue labels update' : null,
                    ]))->required(),
                    TextInput::make('filename')->default('manual-batch.csv')->required()->maxLength(150),
                    Textarea::make('csv_rows')->label('CSV rows (header + rows, e.g. sku,physical,version)')
                        ->rows(6)->required(),
                ])
                ->action(function (array $d, Action $a): void {
                    static::runAction($a, function () use ($d) {
                        $rows = static::parseCsvRows($d['csv_rows']);

                        return app(AdminImportService::class)->preview(static::staff(), $d['kind'], $d['filename'], $rows);
                    }, 'Import preview generated');
                }),
        ])->recordActions([
            Action::make('commit')->label('Commit import')->color('success')->requiresConfirmation()
                ->visible(fn (ImportRun $r) => $r->status === 'PREVIEWED' && match ($r->kind) {
                    'STOCK' => static::allows('stock.import'),
                    'PRICES' => static::allows('import.prices'),
                    'CATALOGUE' => static::allows('import.catalogue'),
                    default => false,
                })
                ->action(fn (ImportRun $r, Action $a) => static::runAction($a, fn () => app(AdminImportService::class)->commit(static::staff(), $r->id, $r->version), 'Import committed')),
            Action::make('rollback')->label('Rollback')->color('danger')->requiresConfirmation()
                ->visible(fn (ImportRun $r) => $r->status === 'COMMITTED' && static::allows('import.rollback') && match ($r->kind) {
                    'STOCK' => static::allows('stock.import'),
                    'PRICES' => static::allows('import.prices'),
                    'CATALOGUE' => static::allows('import.catalogue'),
                    default => false,
                })
                ->action(fn (ImportRun $r, Action $a) => static::runAction($a, fn () => app(AdminImportService::class)->rollback(static::staff(), $r->id, $r->version), 'Import rolled back')),
        ]);
    }

    /** @return list<array<string, string>> */
    private static function parseCsvRows(string $raw): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $raw) ?: [])));
        if (count($lines) < 2) {
            return [];
        }
        $headers = array_map('trim', str_getcsv($lines[0]));
        $rows = [];
        for ($i = 1; $i < count($lines); $i++) {
            $values = str_getcsv($lines[$i]);
            if (count($values) === count($headers)) {
                $rows[] = array_combine($headers, array_map('trim', $values));
            }
        }

        return $rows;
    }

    public static function getPages(): array
    {
        return ['index' => ManageImportRuns::route('/')];
    }
}
