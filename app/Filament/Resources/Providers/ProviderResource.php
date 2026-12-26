<?php

namespace App\Filament\Resources\Providers;

use App\Filament\Resources\Providers\Pages\ManageProviders;
use App\Filament\StaffResource;
use App\Models\Provider;
use App\ProviderRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ProviderResource extends StaffResource
{
    protected static ?string $model = Provider::class;

    protected static string|UnitEnum|null $navigationGroup = 'Staff & Governance';

    protected static ?string $pluralModelLabel = 'Integrations & Providers';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    public static function canViewAny(): bool
    {
        return static::allows('providers.manage');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'asc')->columns([
            TextColumn::make('kind')->badge(),
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('environment'),
            TextColumn::make('secret_ref')->label('Secret env ref'),
            IconColumn::make('enabled')->boolean(),
            TextColumn::make('version'),
        ])->recordActions([
            Action::make('toggle')->label('Toggle enabled')->requiresConfirmation()
                ->action(function (Provider $p, Action $a): void {
                    static::runAction($a, function () use ($p) {
                        abort_unless(static::hasRecentMfa(), 403);

                        return app(ProviderRegistry::class)->configure(static::staff(), $p->code, ! $p->enabled, $p->version);
                    }, 'Provider updated');
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProviders::route('/')];
    }
}
