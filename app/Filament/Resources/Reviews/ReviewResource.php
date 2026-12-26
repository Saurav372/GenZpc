<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Filament\StaffResource;
use App\Models\Review;
use BackedEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ReviewResource extends StaffResource
{
    protected static ?string $model = Review::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue & Stock';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    public static function canViewAny(): bool
    {
        return static::allows('reviews.moderate');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->select('reviews.*')->selectSub(
            DB::table('review_eligibilities as e')->join('products as p', 'p.id', '=', 'e.product_id')
                ->whereColumn('e.id', 'reviews.eligibility_id')->select('p.name'), 'product');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')->columns([
            TextColumn::make('product')->wrap(),
            TextColumn::make('rating')->suffix(' / 5')->sortable(),
            TextColumn::make('body')->wrap(),
            TextColumn::make('moderation')->badge(),
            TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->filters([SelectFilter::make('moderation')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])])
            ->recordActions([
                static::change('moderate', 'reviews.moderate')->hidden(fn (Review $record) => $record->moderation !== 'pending')
                    ->modalDescription(fn (Review $record) => $record->body)
                    ->fillForm(fn (Review $record) => ['stamp' => hash('sha256', $record->rating.$record->body)])
                    ->schema([Hidden::make('stamp'), Radio::make('decision')->options(['approved' => 'Approve', 'rejected' => 'Reject'])->required()]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
