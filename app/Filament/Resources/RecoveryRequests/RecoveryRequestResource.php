<?php

namespace App\Filament\Resources\RecoveryRequests;

use App\Audit;
use App\Filament\Resources\RecoveryRequests\Pages\ManageRecoveryRequests;
use App\Filament\StaffResource;
use App\Models\RecoveryRequest;
use App\Models\User;
use App\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

class RecoveryRequestResource extends StaffResource
{
    protected static ?string $model = RecoveryRequest::class;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Service';

    protected static ?string $pluralModelLabel = 'Account Recovery';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function canViewAny(): bool
    {
        return static::allows('recovery.view')
            || static::allows('recovery.open')
            || static::allows('recovery.approve')
            || static::allows('recovery.reject');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('reference')->searchable()->copyable(),
            TextColumn::make('customer.public_id')->label('Customer Public ID')->searchable(),
            TextColumn::make('state')->badge()->color(fn (string $state) => match ($state) {
                'complete', 'approved' => 'success', 'rejected' => 'danger', 'proven' => 'info', default => 'warning',
            }),
            TextColumn::make('proof_kind')->placeholder('-'),
            TextColumn::make('opener.display_name')->label('Opened by'),
            TextColumn::make('reviewer.display_name')->label('Reviewed by')->placeholder('-'),
            TextColumn::make('expires_at')->dateTime(),
        ])->headerActions([
            Action::make('openRecovery')->label('Open recovery case')
                ->visible(fn () => static::allows('recovery.open'))
                ->schema([
                    Select::make('customer_id')->label('Customer')->options(fn () => User::where('status', 'active')->whereNotNull('public_id')->orderBy('name')->limit(100)->pluck('public_id', 'id'))->searchable()->required(),
                ])
                ->action(function (array $d, Action $a): void {
                    static::runAction($a, function () use ($d) {
                        $actor = static::staff();
                        app(StaffAccess::class)->require($actor, 'recovery.open');

                        return DB::transaction(function () use ($d, $actor) {
                            $user = User::lockForUpdate()->findOrFail((int) $d['customer_id']);
                            $reference = (string) Str::uuid();
                            DB::table('recovery_requests')->insert([
                                'reference' => $reference,
                                'customer_id' => $user->id,
                                'opened_by' => $actor->id,
                                'epoch' => $user->session_epoch,
                                'state' => 'open',
                                'expires_at' => now()->addDay(),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            Audit::record($actor->id, 'recovery.open', 'case', $reference, ['customer' => $user->id]);

                            return $reference;
                        });
                    }, 'Recovery case opened');
                }),
        ])->recordActions([
            Action::make('approve')->label('Approve')->color('success')->requiresConfirmation()
                ->visible(fn (RecoveryRequest $r) => $r->state === 'proven' && static::allows('recovery.approve'))
                ->action(fn (RecoveryRequest $r, Action $a) => static::runAction($a, fn () => static::reviewCase($r, true), 'Recovery approved')),
            Action::make('reject')->label('Reject')->color('danger')->requiresConfirmation()
                ->visible(fn (RecoveryRequest $r) => $r->state === 'proven' && static::allows('recovery.reject'))
                ->action(fn (RecoveryRequest $r, Action $a) => static::runAction($a, fn () => static::reviewCase($r, false), 'Recovery rejected')),
        ]);
    }

    private static function reviewCase(RecoveryRequest $r, bool $approve): string
    {
        $staff = static::staff();
        app(StaffAccess::class)->require($staff, $approve ? 'recovery.approve' : 'recovery.reject');
        abort_unless(static::hasRecentMfa(), 403);

        return DB::transaction(function () use ($r, $staff, $approve) {
            $case = DB::table('recovery_requests')->where(['id' => $r->id, 'state' => 'proven'])->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_unless($case && DB::table('users')->where(['id' => $case->customer_id, 'session_epoch' => $case->epoch, 'status' => 'active'])->exists(), 422);
            $state = $approve ? 'approved' : 'rejected';
            DB::table('recovery_requests')->where('id', $case->id)->update(['state' => $state, 'reviewed_by' => $staff->id, 'updated_at' => now()]);
            Audit::record($staff->id, 'recovery.'.$state, 'case', $case->reference);

            return $state;
        });
    }

    public static function getPages(): array
    {
        return ['index' => ManageRecoveryRequests::route('/')];
    }
}
