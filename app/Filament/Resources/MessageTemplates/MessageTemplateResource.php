<?php

namespace App\Filament\Resources\MessageTemplates;

use App\Filament\Resources\MessageTemplates\Pages\ManageMessageTemplates;
use App\Filament\StaffResource;
use App\Models\MessageTemplate;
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

class MessageTemplateResource extends StaffResource
{
    protected static ?string $model = MessageTemplate::class;

    protected static string|UnitEnum|null $navigationGroup = 'Content & Marketing';

    protected static ?string $pluralModelLabel = 'Message Templates';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function canViewAny(): bool
    {
        return static::allows('content.edit');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('channel')->badge(),
            TextColumn::make('event_name')->searchable(),
            TextColumn::make('subject')->placeholder('-'),
            IconColumn::make('enabled')->boolean(),
        ])->headerActions([
            Action::make('createTemplate')->label('New template')
                ->schema([
                    TextInput::make('code')->required()->maxLength(64),
                    Select::make('channel')->options(['EMAIL' => 'Email', 'WHATSAPP' => 'WhatsApp'])->required(),
                    TextInput::make('event_name')->required()->maxLength(80),
                    TextInput::make('subject')->maxLength(180),
                    Textarea::make('body')->rows(5)->required(),
                    Toggle::make('enabled')->default(true),
                ])
                ->action(fn (array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->saveMessageTemplate(static::staff(), null, $d, 0))),
        ])->recordActions([
            Action::make('editTemplate')->label('Edit')
                ->fillForm(fn (MessageTemplate $m) => $m->only(['channel', 'event_name', 'subject', 'body', 'enabled', 'version']))
                ->schema([
                    Hidden::make('version'),
                    Select::make('channel')->options(['EMAIL' => 'Email', 'WHATSAPP' => 'WhatsApp'])->required(),
                    TextInput::make('event_name')->required()->maxLength(80),
                    TextInput::make('subject')->maxLength(180),
                    Textarea::make('body')->rows(5)->required(),
                    Toggle::make('enabled'),
                ])
                ->action(fn (MessageTemplate $m, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->saveMessageTemplate(static::staff(), $m->id, $d, (int) $d['version']))),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessageTemplates::route('/')];
    }
}
