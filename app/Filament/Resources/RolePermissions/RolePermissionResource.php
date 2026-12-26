<?php

namespace App\Filament\Resources\RolePermissions;

use App\Filament\Resources\RolePermissions\Pages\ManageRolePermissions;
use App\Filament\StaffResource;
use App\Models\Role;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class RolePermissionResource extends StaffResource
{
    protected static ?string $model = Role::class;

    protected static string|UnitEnum|null $navigationGroup = 'Staff & Governance';

    protected static ?string $pluralModelLabel = 'Roles & Permissions';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    public static function canViewAny(): bool
    {
        return static::allows('roles.manage') || static::allows('permissions.manage');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'asc')->columns([
            TextColumn::make('code')->searchable()->sortable(),
            TextColumn::make('name')->searchable(),
            IconColumn::make('system_role')->boolean(),
            TextColumn::make('grants_count')->label('Granted permissions')->state(fn (Role $r) => DB::table('role_permissions')->where('role_id', $r->id)->count()),
        ])->recordActions([
            Action::make('togglePermission')->label('Grant / revoke permission')
                ->visible(fn (Role $r) => $r->code !== 'super_admin' && static::allows('permissions.manage'))
                ->schema([
                    Select::make('permission_code')->label('Permission (non-SA-only)')
                        ->options(fn () => DB::table('permissions')->where('sa_only', false)->orderBy('code')->pluck('code', 'code'))
                        ->searchable()->required(),
                    Toggle::make('enabled')->label('Grant permission')->default(true),
                ])
                ->action(fn (Role $r, array $d, Action $a) => static::runAction($a, fn () => app(SupportAndContentService::class)->toggleRolePermission(static::staff(), $r->id, $d['permission_code'], (bool) $d['enabled'], static::recentMfaAt()), 'Role permission updated')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRolePermissions::route('/')];
    }
}
