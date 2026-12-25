<?php

namespace App\Filament\Resources\BuildRecords;

use App\Catalogue;
use App\Filament\Resources\BuildRecords\Pages\ManageBuildRecords;
use App\Filament\StaffResource;
use App\Models\BuildRecord;
use App\StaffAccess;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BuildRecordResource extends StaffResource
{
    protected static ?string $model = BuildRecord::class;

    protected static ?string $modelLabel = 'Quotation';

    public static function canViewAny(): bool
    {
        return static::allows('quotes.verify');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('kind', 'quote');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('id')->sortable(), TextColumn::make('previous_id')->label('Revises'),
            TextColumn::make('configuration')->state(fn (BuildRecord $record) => collect($record->parts)->map(fn ($p) => $p['sku'].' · '.$p['name'].' '.$p['option'])->join(' / '))->wrap(),
            TextColumn::make('total')->money('INR', divideBy: 100), TextColumn::make('status')->badge(), TextColumn::make('valid_until')->dateTime(),
        ])->recordActions([Action::make('verify')->requiresConfirmation()->modalDescription('Confirm current pricing, component fit, cooling, connectors and power requirements.')->visible(fn (BuildRecord $record) => $record->active() && $record->status === 'pending')
            ->action(function (BuildRecord $record) {
                app(StaffAccess::class)->execute(auth('staff')->id(), 'quotes.verify', 'quote-'.$record->id, [], function () use ($record) {
                    $q = BuildRecord::lockForUpdate()->findOrFail($record->id);
                    abort_unless($q->active() && $q->status === 'pending', 409);
                    $items = app(Catalogue::class)->items()->keyBy('id');
                    foreach ($q->parts as $part) {
                        $item = $items->get($part['id']);
                        abort_unless($item && $item['purchasable'] && array_intersect_key($item, $part) == $part, 409);
                    }
                    $q->forceFill(['status' => 'verified'])->save();
                });
            })]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBuildRecords::route('/')];
    }
}
