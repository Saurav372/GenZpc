<?php

namespace App\Filament\Pages;

use App\Audit;
use App\FoundationHealth;
use App\StaffAccess;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class OperationsHealthPage extends Page
{
    protected string $view = 'filament.pages.operations-health-page';

    protected static string|UnitEnum|null $navigationGroup = 'Staff & Governance';

    protected static ?string $navigationLabel = 'Operations Health';

    protected static ?string $title = 'Operations & Queue Health';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    public static function canAccess(): bool
    {
        $user = auth('staff')->user();

        return $user !== null && app(StaffAccess::class)->allows($user, 'audit.security');
    }

    public function getHealth(): array
    {
        $staff = auth('staff')->user();
        abort_unless($staff, 401);
        app(StaffAccess::class)->require($staff, 'audit.security');
        Audit::record($staff->id, 'operations.view', 'foundation', 'admin_health_page');

        return app(FoundationHealth::class)->snapshot() + [
            'execution_mode' => (string) config('foundation.execution_mode', 'worker'),
        ];
    }
}
