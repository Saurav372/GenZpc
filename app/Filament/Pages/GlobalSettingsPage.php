<?php

namespace App\Filament\Pages;

use App\SettingVersionStore;
use App\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use LogicException;
use UnitEnum;

class GlobalSettingsPage extends Page
{
    protected string $view = 'filament.pages.global-settings-page';

    protected static string|UnitEnum|null $navigationGroup = 'Staff & Governance';

    protected static ?string $navigationLabel = 'Global Settings';

    protected static ?string $title = 'Global Settings';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public static function canAccess(): bool
    {
        $user = auth('staff')->user();

        return $user !== null && app(StaffAccess::class)->allows($user, 'settings.edit');
    }

    public function getSettings(): array
    {
        $store = app(SettingVersionStore::class);

        return [
            'idle_minutes' => $store->effective('global', 'idle_minutes', now()) ?? ['version' => 0, 'value' => 30],
            'stock_threshold' => $store->effective('global', 'stock_threshold', now()) ?? ['version' => 0, 'value' => 5],
            'display_threshold' => $store->effective('global', 'display_threshold', now()) ?? ['version' => 0, 'value' => 10],
            'reservation_minutes' => $store->effective('global', 'reservation_minutes', now()) ?? ['version' => 0, 'value' => 15],
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateSetting')->label('Change setting version')
                ->visible(fn () => static::canAccess())
                ->fillForm(fn () => [
                    'idle_minutes' => (int) ($this->getSettings()['idle_minutes']['value'] ?? 30),
                    'idle_version' => (int) ($this->getSettings()['idle_minutes']['version'] ?? 0),
                    'stock_threshold' => (int) ($this->getSettings()['stock_threshold']['value'] ?? 5),
                    'stock_version' => (int) ($this->getSettings()['stock_threshold']['version'] ?? 0),
                    'display_threshold' => (int) ($this->getSettings()['display_threshold']['value'] ?? 10),
                    'display_version' => (int) ($this->getSettings()['display_threshold']['version'] ?? 0),
                ])
                ->schema([
                    TextInput::make('idle_minutes')->label('Staff session idle timeout (10-60 min)')->integer()->minValue(10)->maxValue(60)->required(),
                    TextInput::make('stock_threshold')->label('Global low stock threshold')->integer()->minValue(0)->maxValue(100000)->required(),
                    TextInput::make('display_threshold')->label('Display scarcity threshold')->integer()->minValue(0)->maxValue(100000)->required(),
                    TextInput::make('reason')->label('Change reason')->maxLength(255),
                ])
                ->action(function (array $data): void {
                    $staff = auth('staff')->user();
                    abort_unless($staff, 401);
                    app(StaffAccess::class)->require($staff, 'settings.edit');
                    $mfaAt = request()->attributes->get('mfa_at') ?? $staff->mfa_at;
                    abort_if(! $mfaAt || Carbon::parse($mfaAt)->lt(now()->subMinutes(10)), 403);

                    $current = $this->getSettings();
                    $store = app(SettingVersionStore::class);
                    try {
                        foreach (['idle_minutes', 'stock_threshold', 'display_threshold'] as $key) {
                            $newVal = (int) $data[$key];
                            if ($newVal !== (int) $current[$key]['value'] || $current[$key]['version'] === 0) {
                                $store->append($staff->id, 'global', $key, (int) $current[$key]['version'], $newVal, now(), $data['reason'] ?? null);
                            }
                        }
                        Notification::make()->success()->title('Global settings updated')->send();
                    } catch (LogicException) {
                        Notification::make()->danger()->title('Setting version conflict; refresh and retry.')->send();
                    }
                }),
        ];
    }
}
