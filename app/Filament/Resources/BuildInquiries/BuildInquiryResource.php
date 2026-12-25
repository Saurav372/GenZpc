<?php

namespace App\Filament\Resources\BuildInquiries;

use App\Filament\Resources\BuildInquiries\Pages\ManageBuildInquiries;
use App\Filament\StaffResource;
use App\Models\BuildInquiry;
use App\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BuildInquiryResource extends StaffResource
{
    protected static ?string $model = BuildInquiry::class;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    public static function canViewAny(): bool
    {
        return static::allows('sales.view');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('created_at')->label('Received')->dateTime()->sortable(),
            TextColumn::make('name')->description(fn (BuildInquiry $record) => $record->contact)->wrap(),
            TextColumn::make('primary_use')->badge(),
            TextColumn::make('budget')->wrap(),
            TextColumn::make('notes')->wrap(),
            TextColumn::make('handled_at')->dateTime()->placeholder('New'),
        ])->filters([Filter::make('unhandled')->query(fn (Builder $query) => $query->whereNull('handled_at'))])
            ->recordActions([
                Action::make('handled')->label('Mark handled')->requiresConfirmation()
                    ->visible(fn (BuildInquiry $record) => ! $record->handled_at && static::allows('sales.status'))
                    ->action(fn (BuildInquiry $record) => app(StaffAccess::class)->execute(auth('staff')->id(), 'sales.status', 'inquiry-'.$record->getKey(), [],
                        fn () => $record->forceFill(['handled_at' => now()])->save())),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBuildInquiries::route('/')];
    }
}
