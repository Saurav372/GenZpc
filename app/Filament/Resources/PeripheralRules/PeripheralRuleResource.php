<?php

namespace App\Filament\Resources\PeripheralRules;

use App\CompatibilityEngine;
use App\Filament\Resources\PeripheralRules\Pages\ManagePeripheralRules;
use App\Filament\StaffResource;
use App\Models\PeripheralRule;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PeripheralRuleResource extends StaffResource
{
    protected static ?string $model = PeripheralRule::class;

    protected static string|UnitEnum|null $navigationGroup = 'PC Builder & Compatibility';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    public static function canViewAny(): bool
    {
        return static::allows('rules.create') || static::allows('rules.edit');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('name')->searchable(),
            TextColumn::make('source_category')->description(fn (PeripheralRule $r) => $r->rule_kind.' -> '.$r->target_category),
            TextColumn::make('message')->wrap(),
            IconColumn::make('enabled')->boolean(),
        ])->headerActions([
            Action::make('createPeripheralRule')->label('New peripheral rule')
                ->visible(fn () => static::allows('rules.create'))
                ->schema(static::formFields(true))
                ->action(fn (array $data, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->savePeripheralRule(static::staff(), null, $data, 0))),
        ])->recordActions([
            Action::make('editPeripheralRule')->label('Edit')
                ->visible(fn () => static::allows('rules.edit'))
                ->fillForm(fn (PeripheralRule $r) => $r->only(['name', 'source_category', 'target_category', 'rule_kind', 'message', 'enabled', 'version']))
                ->schema(static::formFields(false))
                ->action(fn (PeripheralRule $r, array $data, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->savePeripheralRule(static::staff(), $r->id, $data, (int) $data['version']))),
        ]);
    }

    private static function formFields(bool $create): array
    {
        return [
            ...($create ? [TextInput::make('code')->required()->maxLength(64)] : [Hidden::make('version')]),
            TextInput::make('name')->required()->maxLength(140),
            TextInput::make('source_category')->required()->maxLength(80),
            TextInput::make('target_category')->required()->maxLength(80),
            Select::make('rule_kind')->options(['RECOMMEND' => 'Recommend', 'REQUIRES' => 'Requires', 'EXCLUDE' => 'Exclude'])->required(),
            TextInput::make('message')->required()->maxLength(255),
            Toggle::make('enabled')->default(true),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ManagePeripheralRules::route('/')];
    }
}
