<?php

namespace App\Filament\Resources\BuildRecords;

use App\Catalogue;
use App\Filament\Resources\BuildRecords\Pages\ManageBuildRecords;
use App\Filament\StaffResource;
use App\Models\BuildRecord;
use App\StaffAccess;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class BuildRecordResource extends StaffResource
{
    protected static ?string $model = BuildRecord::class;

    protected static ?string $modelLabel = 'Quotation';

    protected static string|UnitEnum|null $navigationGroup = 'PC Builder & Compatibility';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function canViewAny(): bool
    {
        return static::allows('quotes.verify')
            || static::allows('builds.verify')
            || static::allows('assembly.approve')
            || static::allows('builds.override');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('kind', 'quote');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('previous_id')->label('Revises'),
            TextColumn::make('configuration')->state(fn (BuildRecord $record) => collect($record->parts)->map(fn ($p) => $p['sku'].' · '.$p['name'].' '.$p['option'])->join(' / '))->wrap(),
            TextColumn::make('total')->money('INR', divideBy: 100),
            TextColumn::make('status')->badge(),
            TextColumn::make('valid_until')->dateTime(),
        ])->recordActions([
            Action::make('verify')->requiresConfirmation()->modalDescription('Confirm current pricing, component fit, cooling, connectors and power requirements.')
                ->visible(fn (BuildRecord $record) => $record->active() && $record->status === 'pending' && static::allows('quotes.verify'))
                ->action(function (BuildRecord $record) {
                    app(StaffAccess::class)->execute(auth('staff')->id(), 'quotes.verify', 'quote-'.$record->id, [], function () use ($record) {
                        $q = BuildRecord::lockForUpdate()->findOrFail($record->id);
                        abort_unless($q->active() && $q->status === 'pending', 409);
                        $items = app(Catalogue::class)->items()->keyBy('id');
                        foreach ($q->parts as $part) {
                            $item = $items->get($part['id']);
                            abort_unless($item && $item['purchasable'] && array_intersect_key($item, $part) == $part, 409);
                        }
                        $q->forceFill(['status' => 'verified', 'verified_by' => auth('staff')->id()])->save();
                    });
                }),
            Action::make('verifyFit')->label('Verify build fit')->requiresConfirmation()
                ->visible(fn (BuildRecord $record) => $record->active() && $record->status === 'pending' && static::allows('builds.verify'))
                ->action(fn (BuildRecord $record, Action $action) => static::runAction($action, fn () => app(SupportAndContentService::class)->verifyBuildFit(static::staff(), $record->id), 'Build fit verified')),
            Action::make('approveAssembly')->label('Approve assembly')
                ->visible(fn (BuildRecord $record) => $record->active() && in_array($record->status, ['verified', 'pending'], true) && (static::allows('assembly.approve') || static::allows('builds.override')))
                ->schema([Textarea::make('notes')->label('Assembly / clearance sign-off note')->maxLength(500)])
                ->action(fn (BuildRecord $record, array $data, Action $action) => static::runAction($action, fn () => app(SupportAndContentService::class)->approveBuildAssembly(static::staff(), $record->id, ! static::allows('assembly.approve') && static::allows('builds.override'), $data['notes'] ?? null), 'Assembly approved')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBuildRecords::route('/')];
    }
}
