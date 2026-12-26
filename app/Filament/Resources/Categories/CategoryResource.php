<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\StaffResource;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends StaffResource
{
    protected static ?string $model = Category::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue & Stock';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function canViewAny(): bool
    {
        return static::allows('templates.view') || static::allows('templates.edit');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('parent.name')->label('Parent')->placeholder('Top level'),
            TextColumn::make('attributes')->label('Specifications')->formatStateUsing(fn (string $state) => implode(', ', json_decode($state, true)))->wrap(),
        ])->headerActions([static::categoryAction()->name('newCategory')->label('New category')])
            ->recordActions([
                static::categoryAction()->label('Edit')->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (Category $record) => ['name' => $record->name, 'parent_id' => $record->parent_id, 'attributes' => implode(', ', json_decode($record->getAttribute('attributes'), true))]),
            ]);
    }

    private static function categoryAction(): Action
    {
        return static::change('category', 'templates.edit')->schema([
            TextInput::make('name')->required()->maxLength(90),
            Select::make('parent_id')->label('Parent')->options(fn (?Category $record) => Category::query()->when($record, fn ($query) => $query->whereKeyNot($record->id))->orderBy('name')->pluck('name', 'id')),
            TextInput::make('attributes')->label('Specifications')->helperText('Separate the specification names with commas.')->required()->maxLength(800),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCategories::route('/')];
    }
}
