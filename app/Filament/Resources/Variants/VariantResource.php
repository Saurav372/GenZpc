<?php

namespace App\Filament\Resources\Variants;

use App\Catalogue;
use App\Filament\Resources\Variants\Pages\ManageVariants;
use App\Filament\StaffResource;
use App\Models\Variant;
use App\SupportAndContentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

class VariantResource extends StaffResource
{
    protected static ?string $model = Variant::class;

    protected static ?string $pluralModelLabel = 'Products';

    protected static ?string $modelLabel = 'Product';

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue & Stock';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    public static function canViewAny(): bool
    {
        return static::allows('catalogue.view') && static::allows('stock.view');
    }

    public static function getEloquentQuery(): Builder
    {
        $variants = app(Catalogue::class)->query(false)
            ->selectRaw('coalesce(v.sale, v.regular) as price')
            ->selectSub(DB::table('media_tasks')->select('state')->whereColumn('variant_id', 'v.id')->latest('id')->limit(1), 'media_state')
            ->selectSub(DB::table('low_stock_alerts')->select('threshold')->whereColumn('variant_id', 'v.id')->whereNull('cleared_at'), 'alert');

        return parent::getEloquentQuery()->fromSub($variants, 'variants')->select('variants.*');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('image')->label('')->size(48)->state(function (Variant $record): ?string {
                    if (! $record->image) {
                        return null;
                    }
                    if (preg_match('/^part-\d+\.webp$/D', $record->image)) {
                        return asset($record->image);
                    }

                    return url('/staff/catalogue/images/'.$record->image);
                }),
                TextColumn::make('latest')->label('Spec revision')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('available')->label('Available')->state(fn (Variant $record) => max(0, $record->physical - $record->held))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')->label('Product')->description(fn (Variant $record) => $record->brand.' · '.$record->option_label)->searchable(['name', 'brand', 'option_label', 'genzpc_sku'])->sortable()->wrap(),
                TextColumn::make('genzpc_sku')->label('SKU')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('category')->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'published' => 'success', 'archived' => 'gray', default => 'warning',
                }),
                TextColumn::make('spec_status')->label('Specs')->badge()->color(fn (?string $state) => match ($state) {
                    'VERIFIED' => 'success', 'NEEDS_UPDATE' => 'danger', default => 'warning',
                })->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price')->money('INR', divideBy: 100)->sortable()->placeholder('Unset'),
                TextColumn::make('physical')->label('Stock')->sortable()->description(fn (Variant $record) => $record->held.' reserved')->color(fn (Variant $record) => $record->alert !== null ? 'danger' : null),
                TextColumn::make('media_state')->label('Image processing')->badge()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']),
                SelectFilter::make('category_id')->label('Category')->options(fn () => static::categories()),
                Filter::make('low')->label('Low stock')->query(fn (Builder $query) => $query->whereNotNull('alert')),
            ])
            ->headerActions([
                static::change('create', 'catalogue.create')->label('New product')->schema(static::details(true)),
                static::change('defaults', 'stock.global')->label('Stock settings')->color('gray')
                    ->hidden(fn () => ! static::allows('stock.display'))
                    ->fillForm(fn () => (array) DB::table('catalogue_settings')->first(['low_threshold', 'display_threshold']))
                    ->schema([static::quantity('low_threshold')->required(), static::quantity('display_threshold')->required()]),
            ])
            ->recordActions([
                static::change('edit', 'catalogue.edit')->icon(Heroicon::PencilSquare)
                    ->fillForm(function (Variant $record): array {
                        $specs = json_decode($record->specs ?? '{}', true);
                        $data = $record->only(['name', 'brand', 'category_id', 'manufacturer', 'option_label', 'model', 'manufacturer_sku', 'revision', 'version', 'product_version']);
                        $data['description'] = $record->short_description;
                        $data['specs'] = array_map(fn ($key) => isset($specs[$key]) ? (string) $specs[$key] : null, json_decode($record->getAttribute('attributes'), true));

                        return $data;
                    })->schema(static::details(false)),
                ActionGroup::make([
                    static::pricing(),
                    static::change('stock', 'stock.change')->label('Adjust stock')
                        ->fillForm(fn (Variant $record) => ['stock_version' => $record->stock_version, 'physical' => $record->physical, 'event_key' => (string) Str::uuid()])
                        ->schema([Hidden::make('stock_version'), Hidden::make('event_key'), static::quantity('physical')->label('Physical quantity')->required(), TextInput::make('reason')->required()->maxLength(255)]),
                    static::change('threshold', 'stock.threshold')->label('Low stock alert')
                        ->fillForm(fn (Variant $record) => $record->only(['low_override', 'stock_version']))
                        ->schema([Hidden::make('stock_version'), static::quantity('low_override')->label('Low stock threshold')->helperText('Leave blank to use the global threshold.')]),
                    static::change('image', 'media.edit')->label('Upload image')
                        ->fillForm(fn (Variant $record) => ['version' => $record->version])
                        ->schema([Hidden::make('version'), FileUpload::make('file')->label('Product image')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(6144)->storeFiles(false)->required()]),
                    static::visibilityAction('publish')->hidden(fn (Variant $record) => $record->status === 'published'),
                    static::visibilityAction('archive')->color('danger')->hidden(fn (Variant $record) => $record->status === 'archived'),
                    Action::make('specCheck')->label('Spec verification')
                        ->visible(fn () => static::allows('specifications.verify') || static::allows('specifications.flag') || static::allows('specifications.override'))
                        ->schema([
                            Select::make('decision')->options(fn (): array => array_filter([
                                'VERIFIED' => static::allows('specifications.verify') ? 'Verified' : null,
                                'NEEDS_UPDATE' => static::allows('specifications.flag') ? 'Flag needs update' : null,
                                'OVERRIDE' => static::allows('specifications.override') ? 'Super Admin override verified' : null,
                            ]))->required(),
                            Textarea::make('reason')->maxLength(255),
                        ])
                        ->action(fn (Variant $record, array $data, Action $action) => static::runAction($action, fn () => app(SupportAndContentService::class)->verifyVariantSpecs(static::staff(), $record->id, $data['decision'], $data['reason'] ?? null))),
                ]),
            ]);
    }

    private static function visibilityAction(string $operation): Action
    {
        return static::change($operation, 'catalogue.edit')->requiresConfirmation()
            ->fillForm(fn (Variant $record) => ['version' => $record->version])
            ->schema([Hidden::make('version')]);
    }

    private static function pricing(): Action
    {
        $price = fn (string $name) => TextInput::make($name)->numeric()->minValue(0.01)->step(0.01)->prefix('₹');

        return static::change('price', 'pricing.edit')->label('Edit prices')
            ->fillForm(function (Variant $record): array {
                $data = $record->only(['gst', 'version']);
                foreach (['regular', 'sale', 'mrp'] as $key) {
                    $data[$key] = $record->$key === null ? null : $record->$key / 100;
                }

                return $data;
            })
            ->schema([
                Hidden::make('version'), $price('regular')->required(), $price('sale')->lt('regular'), $price('mrp')->label('MRP')->gte('regular'),
                TextInput::make('gst')->label('GST')->suffix('%')->numeric()->minValue(0)->maxValue(100)->required(),
            ]);
    }

    private static function quantity(string $name): TextInput
    {
        return TextInput::make($name)->integer()->minValue(0)->maxValue(999999);
    }

    private static function categories(): array
    {
        return DB::table('categories')->whereNull('archived_at')->orderBy('name')->pluck('name', 'id')->all();
    }

    private static function details(bool $create): array
    {
        $fields = $create ? [
            Select::make('product_id')->label('Existing product')->placeholder('Create a new product')
                ->getSearchResultsUsing(fn (string $search) => DB::table('products')->where('name', 'like', '%'.$search.'%')->limit(50)->pluck('name', 'id')->all())
                ->getOptionLabelUsing(fn ($value) => DB::table('products')->where('id', $value)->value('name'))
                ->searchable()->live()->afterStateUpdated(fn (Set $set) => $set('specs', [])),
        ] : [Hidden::make('version'), Hidden::make('product_version')];

        return [
            ...$fields,
            Group::make([
                TextInput::make('name')->required()->maxLength(160),
                TextInput::make('brand')->required()->maxLength(100),
                Select::make('category_id')->label('Category')->options(fn () => static::categories())->live()->required()
                    ->afterStateUpdated(fn (Set $set) => $set('specs', [])),
                Textarea::make('description')->required()->maxLength(1600)->columnSpanFull(),
            ])->columns(2)->hidden(fn (Get $get) => $create && $get('product_id')),
            Group::make([
                TextInput::make('manufacturer')->required()->maxLength(100),
                TextInput::make('option_label')->label('Variant')->required()->maxLength(100),
                TextInput::make('model')->maxLength(100),
                TextInput::make('manufacturer_sku')->label('Manufacturer SKU')->maxLength(100),
                TextInput::make('revision')->maxLength(40),
            ])->columns(2),
            Group::make()->columns(2)->schema(function (Get $get) use ($create): array {
                $category = $create && $get('product_id') ? DB::table('products')->where('id', $get('product_id'))->value('primary_category_id') : $get('category_id');
                $attributes = $category ? DB::table('categories')->where('id', $category)->value('attributes') : null;
                $fields = [];
                foreach (json_decode($attributes ?? '[]', true) as $index => $label) {
                    $fields[] = TextInput::make('specs.'.$index)->label($label)->maxLength(180);
                }

                return $fields;
            }),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ManageVariants::route('/')];
    }
}
