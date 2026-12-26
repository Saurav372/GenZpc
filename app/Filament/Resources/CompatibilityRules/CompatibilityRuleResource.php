<?php

namespace App\Filament\Resources\CompatibilityRules;

use App\CompatibilityEngine;
use App\Filament\Resources\CompatibilityRules\Pages\ManageCompatibilityRules;
use App\Filament\StaffResource;
use App\Models\CompatibilityRule;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CompatibilityRuleResource extends StaffResource
{
    protected static ?string $model = CompatibilityRule::class;

    protected static string|UnitEnum|null $navigationGroup = 'PC Builder & Compatibility';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    public static function canViewAny(): bool
    {
        return static::allows('rules.create') || static::allows('rules.edit') || static::allows('rules.test') || static::allows('rules.override');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('name')->searchable()->wrap(),
            TextColumn::make('severity')->badge()->color(fn (string $state) => $state === 'BLOCKER' ? 'danger' : 'warning'),
            TextColumn::make('owner_role')->label('Owner')->badge(),
            TextColumn::make('source_category')->description(fn (CompatibilityRule $r) => $r->source_attribute.' -> '.$r->target_category.'.'.$r->target_attribute),
            TextColumn::make('rule_type'),
            TextColumn::make('published_version')->placeholder('Draft'),
            IconColumn::make('enabled')->boolean(),
        ])->headerActions([
            Action::make('createRule')->label('New rule')
                ->visible(fn () => static::allows('rules.create'))
                ->schema(static::formFields(true))
                ->action(fn (array $data, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->saveRule(static::staff(), null, $data, 0))),
        ])->recordActions([
            Action::make('editRule')->label('Edit')
                ->visible(fn (CompatibilityRule $r) => static::allows('rules.edit') && ($r->owner_role !== 'super_admin' || static::allows('rules.override')))
                ->fillForm(fn (CompatibilityRule $r) => $r->only(['name', 'severity', 'source_category', 'target_category', 'rule_type', 'source_attribute', 'target_attribute', 'margin_value', 'message', 'version']))
                ->schema(static::formFields(false))
                ->action(fn (CompatibilityRule $r, array $data, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->saveRule(static::staff(), $r->id, $data, (int) $data['version']))),
            Action::make('testRule')->label('Test')->requiresConfirmation()
                ->visible(fn () => static::allows('rules.test'))
                ->action(fn (CompatibilityRule $r, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->testRule(static::staff(), $r->id), 'Rule self-test passed')),
            Action::make('publishRule')->label('Publish')->requiresConfirmation()
                ->visible(fn (CompatibilityRule $r) => static::allows('rules.publish') && $r->published_version !== $r->version)
                ->action(fn (CompatibilityRule $r, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->publishRule(static::staff(), $r->id, $r->version), 'Rule published')),
            Action::make('enableRule')->label('Enable')->requiresConfirmation()
                ->visible(fn (CompatibilityRule $r) => ! $r->enabled && $r->published_version !== null && static::allows('rules.enable'))
                ->action(fn (CompatibilityRule $r, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->setRuleEnabled(static::staff(), $r->id, true, $r->version), 'Rule enabled')),
            Action::make('disableRule')->label('Disable')->color('danger')->requiresConfirmation()
                ->visible(fn (CompatibilityRule $r) => $r->enabled && static::allows('rules.disable'))
                ->action(fn (CompatibilityRule $r, Action $action) => static::runAction($action, fn () => app(CompatibilityEngine::class)->setRuleEnabled(static::staff(), $r->id, false, $r->version), 'Rule disabled')),
        ]);
    }

    private static function formFields(bool $create): array
    {
        return [
            ...($create ? [TextInput::make('code')->required()->maxLength(64)] : [Hidden::make('version')]),
            TextInput::make('name')->required()->maxLength(140),
            Select::make('severity')->options(['BLOCKER' => 'Blocker', 'WARNING' => 'Warning'])->required(),
            Select::make('rule_type')->options([
                'EXACT_MATCH' => 'Exact match',
                'MAX_LIMIT' => 'Max limit (source <= target)',
                'MIN_LIMIT' => 'Min limit (target >= source)',
                'WATTAGE_MARGIN' => 'Wattage margin',
            ])->required(),
            TextInput::make('source_category')->required()->maxLength(80),
            TextInput::make('source_attribute')->required()->maxLength(80),
            TextInput::make('target_category')->required()->maxLength(80),
            TextInput::make('target_attribute')->required()->maxLength(80),
            TextInput::make('margin_value')->integer()->default(0),
            TextInput::make('message')->required()->maxLength(255),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ManageCompatibilityRules::route('/')];
    }
}
