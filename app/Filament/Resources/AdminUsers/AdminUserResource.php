<?php

namespace App\Filament\Resources\AdminUsers;

use App\Filament\Resources\AdminUsers\Pages\ManageAdminUsers;
use App\Filament\StaffResource;
use App\Models\AdminUser;
use App\Models\Role;
use App\StaffAccounts;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class AdminUserResource extends StaffResource
{
    protected static ?string $model = AdminUser::class;

    protected static string|UnitEnum|null $navigationGroup = 'Staff & Governance';

    protected static ?string $pluralModelLabel = 'Staff Accounts';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function canViewAny(): bool
    {
        return static::allows('staff.create') || static::allows('staff.assign') || static::allows('roles.manage');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'asc')->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('display_name')->label('Name')->searchable()->sortable(),
            TextColumn::make('email')->searchable()->copyable(),
            TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'active' ? 'success' : 'danger'),
            TextColumn::make('roles')->label('Assigned Roles')->state(function (AdminUser $u): string {
                return DB::table('admin_roles')
                    ->join('roles', 'roles.id', '=', 'admin_roles.role_id')
                    ->where('admin_roles.admin_id', $u->id)
                    ->pluck('roles.name')
                    ->implode(', ') ?: 'None';
            })->wrap(),
            TextColumn::make('mfa_at')->label('Last MFA')->dateTime()->placeholder('Unverified'),
        ])->headerActions([
            Action::make('createStaff')->label('New staff account')
                ->visible(fn () => static::allows('staff.create'))
                ->schema([
                    TextInput::make('email')->email()->required()->maxLength(120),
                    TextInput::make('display_name')->required()->maxLength(120),
                    TextInput::make('password')->password()->required()->minLength(14)->maxLength(72),
                ])
                ->action(function (array $d, Action $a): void {
                    static::runAction($a, function () use ($d) {
                        abort_unless(static::hasRecentMfa(), 403);

                        return app(StaffAccounts::class)->create($d['email'], $d['display_name'], $d['password'], static::staff());
                    }, 'Staff account created');
                }),
        ])->recordActions([
            ActionGroup::make([
                Action::make('assignRole')->label('Assign / revoke role')
                    ->visible(fn (AdminUser $u) => $u->id !== static::staff()?->id && static::allows('staff.assign'))
                    ->schema([
                        Select::make('role')->options(fn () => Role::where('code', '!=', 'super_admin')->orderBy('name')->pluck('name', 'code'))->required(),
                        Toggle::make('enable')->label('Assign (uncheck to revoke)')->default(true),
                    ])
                    ->action(function (AdminUser $u, array $d, Action $a): void {
                        static::runAction($a, function () use ($u, $d) {
                            abort_unless(static::hasRecentMfa(), 403);
                            app(StaffAccounts::class)->change(static::staff(), 'assign', $d['role'], $u->id, (bool) $d['enable']);
                        }, 'Role assignment updated');
                    }),
                Action::make('delegateRole')->label('Delegate role right')
                    ->visible(fn (AdminUser $u) => $u->id !== static::staff()?->id && static::allows('roles.manage'))
                    ->schema([
                        Select::make('role')->options(fn () => Role::whereNotIn('code', ['super_admin', 'admin'])->orderBy('name')->pluck('name', 'code'))->required(),
                        Toggle::make('enable')->default(true),
                    ])
                    ->action(function (AdminUser $u, array $d, Action $a): void {
                        static::runAction($a, function () use ($u, $d) {
                            abort_unless(static::hasRecentMfa(), 403);
                            app(StaffAccounts::class)->change(static::staff(), 'delegate', $d['role'], $u->id, (bool) $d['enable']);
                        }, 'Delegation updated');
                    }),
                Action::make('toggleStatus')->label('Enable / Disable account')
                    ->visible(fn (AdminUser $u) => $u->id !== static::staff()?->id && static::allows('roles.manage'))
                    ->schema([
                        Select::make('role')->options(fn () => Role::where('code', '!=', 'super_admin')->pluck('name', 'code'))->default('sales_executive')->required(),
                        Toggle::make('enable')->label('Active status')->default(false),
                    ])
                    ->action(function (AdminUser $u, array $d, Action $a): void {
                        static::runAction($a, function () use ($u, $d) {
                            abort_unless(static::hasRecentMfa(), 403);
                            app(StaffAccounts::class)->change(static::staff(), 'status', $d['role'], $u->id, (bool) $d['enable']);
                        }, 'Staff status updated');
                    }),
                Action::make('resetMfa')->label('Reset MFA')->color('danger')->requiresConfirmation()
                    ->visible(fn (AdminUser $u) => $u->id !== static::staff()?->id && static::allows('roles.manage'))
                    ->action(function (AdminUser $u, Action $a): void {
                        static::runAction($a, function () use ($u) {
                            abort_unless(static::hasRecentMfa(), 403);
                            $roleCode = DB::table('admin_roles')->join('roles', 'roles.id', '=', 'admin_roles.role_id')->where('admin_roles.admin_id', $u->id)->value('roles.code') ?? 'sales_executive';
                            app(StaffAccounts::class)->change(static::staff(), 'reset-mfa', $roleCode, $u->id, true);
                        }, 'Staff MFA reset');
                    }),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAdminUsers::route('/')];
    }
}
