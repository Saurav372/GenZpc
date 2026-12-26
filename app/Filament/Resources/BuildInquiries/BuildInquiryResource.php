<?php

namespace App\Filament\Resources\BuildInquiries;

use App\Filament\Resources\BuildInquiries\Pages\ManageBuildInquiries;
use App\Filament\StaffResource;
use App\Models\AdminUser;
use App\Models\BuildInquiry;
use App\StaffAccess;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class BuildInquiryResource extends StaffResource
{
    protected static ?string $model = BuildInquiry::class;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Service';

    protected static ?string $pluralModelLabel = 'Sales Enquiries';

    protected static ?string $modelLabel = 'Sales Enquiry';

    protected static ?int $navigationSort = 1;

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
            TextColumn::make('status')->badge()->color(fn (?string $state) => match ($state) {
                'CLOSED' => 'success', 'READ' => 'info', default => 'warning',
            }),
            TextColumn::make('assigned_to')->label('Owner')->formatStateUsing(fn ($state) => $state ? AdminUser::whereKey($state)->value('display_name') : 'Unassigned'),
            TextColumn::make('notes')->wrap(),
            TextColumn::make('handled_at')->dateTime()->placeholder('New'),
        ])->filters([Filter::make('unhandled')->query(fn (Builder $query) => $query->whereNull('handled_at'))])
            ->recordActions([
                Action::make('handled')->label('Mark handled')->requiresConfirmation()
                    ->visible(fn (BuildInquiry $record) => ! $record->handled_at && static::allows('sales.status'))
                    ->action(fn (BuildInquiry $record) => app(StaffAccess::class)->execute(auth('staff')->id(), 'sales.status', 'inquiry-'.$record->getKey(), [],
                        fn () => $record->forceFill(['handled_at' => now(), 'status' => 'CLOSED'])->save())),
                Action::make('assign')->label('Assign')
                    ->visible(fn () => static::allows('sales.assign'))
                    ->schema([
                        Select::make('assigned_to')->label('Sales Executive')
                            ->options(fn () => AdminUser::where('status', 'active')->orderBy('display_name')->pluck('display_name', 'id'))
                            ->required(),
                        Textarea::make('note')->maxLength(500),
                    ])
                    ->action(fn (BuildInquiry $record, array $data, Action $action) => static::runAction($action, fn () => app(SupportAndContentService::class)->updateInquiry(static::staff(), $record->id, (int) $data['assigned_to'], null, $data['note'] ?? null))),
                Action::make('setStatus')->label('Status')
                    ->visible(fn () => static::allows('sales.status'))
                    ->schema([
                        Select::make('status')->options(['NEW' => 'New', 'READ' => 'Read / Active', 'CLOSED' => 'Closed'])->required(),
                        Textarea::make('note')->maxLength(500),
                    ])
                    ->action(fn (BuildInquiry $record, array $data, Action $action) => static::runAction($action, fn () => app(SupportAndContentService::class)->updateInquiry(static::staff(), $record->id, null, $data['status'], $data['note'] ?? null))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBuildInquiries::route('/')];
    }
}
