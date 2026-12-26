<?php

namespace App\Filament\Resources\SupportTickets;

use App\Filament\Resources\SupportTickets\Pages\ManageSupportTickets;
use App\Filament\StaffResource;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\SupportTicket;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SupportTicketResource extends StaffResource
{
    protected static ?string $model = SupportTicket::class;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Service';

    protected static ?string $pluralModelLabel = 'Tech Support Tickets';

    protected static ?string $modelLabel = 'Support Ticket';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    public static function canViewAny(): bool
    {
        return static::allowsAny('support.view', ['all', 'product', 'support']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['order', 'assignee']);
        if (static::hasOnlyManagedScope('support.view')) {
            $query->whereHas('order', fn (Builder $q) => $q->where('manager_id', static::staff()?->id));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('reference')->searchable()->sortable(),
            TextColumn::make('order.reference')->label('Order')->searchable(),
            TextColumn::make('subject')->searchable()->wrap(),
            TextColumn::make('category')->badge(),
            TextColumn::make('priority')->badge()->color(fn (string $state) => match ($state) {
                'URGENT', 'HIGH' => 'danger', 'MEDIUM' => 'warning', default => 'gray',
            }),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'RESOLVED', 'CLOSED' => 'success', 'REOPENED' => 'danger', default => 'info',
            }),
            TextColumn::make('evidence_status')->label('External evidence')->badge(),
            TextColumn::make('assignee.display_name')->label('Assignee')->placeholder('Unassigned'),
        ])->headerActions([
            Action::make('createTicket')->label('Open ticket')
                ->visible(fn () => static::allowsAny('support.view', ['all', 'support']))
                ->schema([
                    Select::make('order_id')->label('Order')->options(fn () => Order::orderByDesc('id')->limit(100)->pluck('reference', 'id'))->searchable()->required(),
                    TextInput::make('subject')->required()->maxLength(180),
                    Select::make('category')->options([
                        'TECH_SUPPORT' => 'Technical Support',
                        'DOA_GUIDE' => 'DOA / Manufacturer Guidance',
                        'WARRANTY_GUIDANCE' => 'Warranty Claim Guidance',
                        'ORDER_ISSUE' => 'Order Support',
                    ])->required(),
                    Select::make('priority')->options(['LOW' => 'Low', 'MEDIUM' => 'Medium', 'HIGH' => 'High', 'URGENT' => 'Urgent'])->default('MEDIUM')->required(),
                ])
                ->action(fn (array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->createTicket(static::staff(), (int) $d['order_id'], $d['subject'], $d['category'], $d['priority']), 'Ticket opened')),
        ])->recordActions([
            ActionGroup::make([
                Action::make('assign')->label('Assign staff')
                    ->visible(fn () => static::allows('support.assign'))
                    ->schema([Select::make('assigned_to')->options(fn () => AdminUser::where('status', 'active')->pluck('display_name', 'id'))->required()])
                    ->action(fn (SupportTicket $t, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->updateTicket(static::staff(), $t->id, 'assign', $d, $t->version), 'Assigned')),
                Action::make('priority')->label('Set priority')
                    ->visible(fn () => static::allows('support.priority'))
                    ->schema([Select::make('priority')->options(['LOW' => 'Low', 'MEDIUM' => 'Medium', 'HIGH' => 'High', 'URGENT' => 'Urgent'])->required()])
                    ->action(fn (SupportTicket $t, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->updateTicket(static::staff(), $t->id, 'priority', $d, $t->version), 'Priority updated')),
                Action::make('evidence')->label('Update evidence status')
                    ->visible(fn () => static::allows('support.evidence'))
                    ->schema([Select::make('evidence_status')->options(['NOT_REQUIRED' => 'Not required', 'AWAITING_EVIDENCE' => 'Awaiting email/WhatsApp evidence', 'EVIDENCE_RECEIVED' => 'Evidence received externally'])->required()])
                    ->action(fn (SupportTicket $t, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->updateTicket(static::staff(), $t->id, 'evidence', $d, $t->version), 'Evidence status updated')),
                Action::make('investigate')->label('Investigate')
                    ->visible(fn (SupportTicket $t) => $t->status !== 'CLOSED' && static::allowsAny('support.investigate', ['all', 'product']))
                    ->schema([Textarea::make('note')->required()->maxLength(500)])
                    ->action(fn (SupportTicket $t, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->updateTicket(static::staff(), $t->id, 'investigate', $d, $t->version), 'Investigation logged')),
                Action::make('resolve')->label('Resolve')
                    ->visible(fn (SupportTicket $t) => ! in_array($t->status, ['RESOLVED', 'CLOSED'], true) && static::allowsAny('support.resolve', ['all', 'product']))
                    ->schema([Textarea::make('resolution_summary')->required()->maxLength(1000)])
                    ->action(fn (SupportTicket $t, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->updateTicket(static::staff(), $t->id, 'resolve', $d, $t->version), 'Ticket resolved')),
                Action::make('close')->label('Close')->requiresConfirmation()
                    ->visible(fn (SupportTicket $t) => $t->status === 'RESOLVED' && static::allows('support.close'))
                    ->action(fn (SupportTicket $t, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->updateTicket(static::staff(), $t->id, 'close', [], $t->version), 'Ticket closed')),
                Action::make('reopen')->label('Reopen')->color('warning')
                    ->visible(fn (SupportTicket $t) => in_array($t->status, ['RESOLVED', 'CLOSED'], true) && static::allows('support.reopen'))
                    ->schema([TextInput::make('reopen_reason')->required()->maxLength(255)])
                    ->action(fn (SupportTicket $t, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->updateTicket(static::staff(), $t->id, 'reopen', $d, $t->version), 'Ticket reopened')),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSupportTickets::route('/')];
    }
}
