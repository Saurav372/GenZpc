<?php

namespace App\Filament\Resources\NewsletterSubscriptions;

use App\Filament\Resources\NewsletterSubscriptions\Pages\ManageNewsletterSubscriptions;
use App\Filament\StaffResource;
use App\Models\NewsletterSubscription;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NewsletterSubscriptionResource extends StaffResource
{
    protected static ?string $model = NewsletterSubscription::class;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Marketing';

    protected static ?string $pluralModelLabel = 'Subscribers';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    public static function canViewAny(): bool
    {
        return static::allows('content.edit') || static::allows('sales.view');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('requested_at', 'desc')->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('requested_at')->label('Consented at')->dateTime()->sortable(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNewsletterSubscriptions::route('/')];
    }
}
