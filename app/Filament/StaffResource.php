<?php

namespace App\Filament;

use App\CatalogueEditor;
use App\Models\AdminUser;
use App\StaffAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

abstract class StaffResource extends Resource
{
    protected static function staff(): ?AdminUser
    {
        return auth('staff')->user();
    }

    protected static function allows(string $permission, array $context = []): bool
    {
        $user = static::staff();

        return $user !== null && app(StaffAccess::class)->allows($user, $permission, $context);
    }

    protected static function allowsAny(string $permission, array $projections = ['all', 'packing', 'billing', 'support', 'sales', 'product', 'hold', 'readonly', 'business']): bool
    {
        $user = static::staff();
        if (! $user) {
            return false;
        }
        $access = app(StaffAccess::class);
        if ($access->allows($user, $permission, ['manager_id' => $user->id])) {
            return true;
        }
        foreach ($projections as $projection) {
            if ($access->allows($user, $permission, $projection === 'all' ? [] : ['projection' => $projection])) {
                return true;
            }
        }

        return false;
    }

    protected static function hasOnlyManagedScope(string $permission): bool
    {
        $user = static::staff();
        if (! $user) {
            return false;
        }
        $scopes = DB::table('role_permissions as rp')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->join('admin_roles as ar', 'ar.role_id', '=', 'rp.role_id')
            ->where('ar.admin_id', $user->id)
            ->where('p.code', $permission)
            ->pluck('rp.scope')
            ->all();

        return in_array('managed', $scopes, true) && ! in_array('all', $scopes, true);
    }

    protected static function recentMfaAt(): ?string
    {
        return request()->attributes->get('mfa_at') ?? static::staff()?->mfa_at?->toIso8601String();
    }

    protected static function hasRecentMfa(): bool
    {
        $mfaAt = static::recentMfaAt();

        return $mfaAt !== null && Carbon::parse($mfaAt)->gte(now()->subMinutes(10));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    protected static function runAction(Action $action, \Closure $callback, string $successTitle = 'Saved'): mixed
    {
        try {
            $result = $callback();
            Notification::make()->success()->title($successTitle)->send();

            return $result;
        } catch (ValidationException $error) {
            Notification::make()->danger()->title($error->validator->errors()->first())->send();
            $action->halt();
        } catch (HttpExceptionInterface $error) {
            $message = match ($error->getStatusCode()) {
                403 => 'Permission denied or recent MFA verification required.',
                409 => 'Conflict or outdated version. Refresh and retry.',
                422 => 'Invalid or disallowed values.',
                429 => 'Rate or daily limit exceeded.',
                default => 'Request failed ('.$error->getStatusCode().').',
            };
            Notification::make()->danger()->title($message)->send();
            $action->halt();
        }

        return null;
    }

    protected static function change(string $operation, string $permission): Action
    {
        return Action::make($operation)
            ->visible(fn (): bool => static::allows($permission))
            ->action(function (array $data, ?Model $record, Action $action) use ($operation): void {
                $files = [];
                if (isset($data['file'])) {
                    $files['file'] = $data['file'];
                    unset($data['file']);
                }
                if ($record) {
                    $key = match ($operation) {
                        'category' => 'category_id',
                        'moderate' => 'review',
                        default => 'id',
                    };
                    $data[$key] = $record->getKey();
                }

                // Use the same validation, permissions, locking and audit trail as staff API requests.
                $request = Request::create('/', 'POST', $data, [], $files);
                $request->setUserResolver(fn () => auth('staff')->user());
                static::runAction($action, fn () => app(CatalogueEditor::class)->change($request, $operation));
            });
    }
}
