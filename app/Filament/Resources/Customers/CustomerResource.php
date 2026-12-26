<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ManageCustomers;
use App\Filament\StaffResource;
use App\Models\CustomerGroup;
use App\Models\User;
use App\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

class CustomerResource extends StaffResource
{
    protected static ?string $model = User::class;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Service';

    protected static ?string $pluralModelLabel = 'Customers & Groups';

    protected static ?string $modelLabel = 'Customer';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function canViewAny(): bool
    {
        return static::allowsAny('customers.view', ['all', 'billing', 'support', 'sales', 'product', 'packing']);
    }

    public static function table(Table $table): Table
    {
        $packingOnly = ! static::allowsAny('customers.view', ['all', 'billing', 'support', 'sales']);

        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('public_id')->label('Public ID')->searchable()->copyable(),
            TextColumn::make('name')->searchable(),
            TextColumn::make('email')->searchable()->hidden($packingOnly),
            TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'active' ? 'success' : 'danger'),
            TextColumn::make('customer_group_id')->label('Group')->formatStateUsing(fn ($state) => $state ? CustomerGroup::whereKey($state)->value('name') : 'Standard'),
            TextColumn::make('orders_count')->label('Orders')->state(fn (User $u) => DB::table('orders')->where('customer_id', $u->id)->count()),
            TextColumn::make('last_login_at')->dateTime()->placeholder('Never'),
        ])->headerActions([
            Action::make('createGroup')->label('New customer group')
                ->visible(fn () => static::allows('customers.view'))
                ->schema([
                    TextInput::make('code')->required()->maxLength(48),
                    TextInput::make('name')->required()->maxLength(100),
                    TextInput::make('discount_percent')->numeric()->minValue(0)->maxValue(50)->default(0)->required(),
                ])
                ->action(fn (array $d, Action $a) => static::runAction($a, fn () => app(StaffAccess::class)->execute(static::staff()->id, 'customers.view', 'customer_group:new', [], fn () => CustomerGroup::create([
                    'code' => strtoupper(Str::slug($d['code'], '_')),
                    'name' => $d['name'],
                    'discount_percent' => $d['discount_percent'],
                ])), 'Customer group created')),
        ])->recordActions([
            Action::make('assignGroup')->label('Assign group')
                ->visible(fn () => static::allows('customers.view'))
                ->fillForm(fn (User $u) => ['customer_group_id' => $u->customer_group_id])
                ->schema([
                    Select::make('customer_group_id')->label('Group')->options(fn () => CustomerGroup::orderBy('name')->pluck('name', 'id'))->placeholder('Standard'),
                ])
                ->action(fn (User $u, array $d, Action $a) => static::runAction($a, fn () => app(StaffAccess::class)->execute(static::staff()->id, 'customers.view', 'customer_group_assign:'.$u->id, [], fn () => $u->forceFill(['customer_group_id' => $d['customer_group_id'] ?: null])->save()), 'Group assigned')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomers::route('/')];
    }
}
