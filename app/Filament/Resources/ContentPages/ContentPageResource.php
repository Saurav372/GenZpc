<?php

namespace App\Filament\Resources\ContentPages;

use App\Filament\Resources\ContentPages\Pages\ManageContentPages;
use App\Filament\StaffResource;
use App\Models\ContentPage;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ContentPageResource extends StaffResource
{
    protected static ?string $model = ContentPage::class;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Marketing';

    protected static ?string $pluralModelLabel = 'Pages, Policies & FAQ';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function canViewAny(): bool
    {
        return static::allows('content.edit') || static::allows('seo.edit');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('slug')->searchable()->sortable(),
            TextColumn::make('kind')->badge(),
            TextColumn::make('title')->searchable()->wrap(),
            IconColumn::make('published')->boolean(),
            TextColumn::make('version'),
            TextColumn::make('updated_at')->dateTime(),
        ])->headerActions([
            Action::make('createPage')->label('New page')
                ->visible(fn () => static::allows('content.edit'))
                ->schema(static::formFields(true))
                ->action(fn (array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->saveContentPage(static::staff(), null, $d, 0))),
        ])->recordActions([
            Action::make('editPage')->label('Edit')
                ->visible(fn () => static::allows('content.edit'))
                ->fillForm(fn (ContentPage $p) => $p->only(['slug', 'kind', 'title', 'summary', 'body', 'seo_title', 'seo_description', 'published', 'version']))
                ->schema(static::formFields(false))
                ->action(fn (ContentPage $p, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->saveContentPage(static::staff(), $p->id, $d, (int) $d['version']))),
        ]);
    }

    private static function formFields(bool $create): array
    {
        return [
            ...($create ? [] : [Hidden::make('version')]),
            Select::make('kind')->options([
                'PAGE' => 'Landing / Guide Page',
                'POLICY' => 'Policy Page',
                'FAQ' => 'FAQ',
                'BANNER' => 'Homepage Banner',
                'COLLECTION' => 'Curated Collection',
            ])->required(),
            TextInput::make('title')->required()->maxLength(160),
            TextInput::make('slug')->required()->maxLength(120),
            Textarea::make('summary')->maxLength(500),
            Textarea::make('body')->rows(6)->required(),
            TextInput::make('seo_title')->maxLength(160)->visible(fn () => static::allows('seo.edit')),
            Textarea::make('seo_description')->maxLength(320)->visible(fn () => static::allows('seo.edit')),
            Toggle::make('published'),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ManageContentPages::route('/')];
    }
}
