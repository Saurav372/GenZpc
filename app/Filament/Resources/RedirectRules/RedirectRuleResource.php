<?php

namespace App\Filament\Resources\RedirectRules;

use App\Filament\Resources\RedirectRules\Pages\ManageRedirectRules;
use App\Filament\StaffResource;
use App\Models\RedirectRule;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RedirectRuleResource extends StaffResource
{
    protected static ?string $model = RedirectRule::class;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Marketing';

    protected static ?string $pluralModelLabel = 'URL Redirects';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    public static function canViewAny(): bool
    {
        return static::allows('seo.edit');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('from_path')->label('From')->searchable()->sortable(),
            TextColumn::make('to_path')->label('To')->searchable(),
            TextColumn::make('status_code')->badge(),
            IconColumn::make('enabled')->boolean(),
        ])->headerActions([
            Action::make('createRedirect')->label('New redirect')
                ->schema([
                    TextInput::make('from_path')->required()->maxLength(255),
                    TextInput::make('to_path')->required()->maxLength(255),
                    Select::make('status_code')->options([301 => '301 Permanent', 302 => '302 Temporary'])->default(301)->required(),
                    Toggle::make('enabled')->default(true),
                ])
                ->action(fn (array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->saveRedirect(static::staff(), null, $d))),
        ])->recordActions([
            Action::make('editRedirect')->label('Edit')
                ->fillForm(fn (RedirectRule $r) => $r->only(['from_path', 'to_path', 'status_code', 'enabled']))
                ->schema([
                    TextInput::make('from_path')->required()->maxLength(255),
                    TextInput::make('to_path')->required()->maxLength(255),
                    Select::make('status_code')->options([301 => '301 Permanent', 302 => '302 Temporary'])->required(),
                    Toggle::make('enabled'),
                ])
                ->action(fn (RedirectRule $r, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->saveRedirect(static::staff(), $r->id, $d))),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRedirectRules::route('/')];
    }
}
