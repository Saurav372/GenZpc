<?php

namespace App\Filament;

use App\CatalogueEditor;
use App\StaffAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

abstract class StaffResource extends Resource
{
    protected static function allows(string $permission): bool
    {
        $user = auth('staff')->user();

        return $user && app(StaffAccess::class)->allows($user, $permission);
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
                try {
                    app(CatalogueEditor::class)->change($request, $operation);
                } catch (ValidationException $error) {
                    Notification::make()->danger()->title($error->validator->errors()->first())->send();
                    $action->halt();
                } catch (HttpExceptionInterface $error) {
                    $message = match ($error->getStatusCode()) {
                        409 => 'Duplicate or outdated data. Close the form and refresh.',
                        422 => 'Check the values and required product details before saving.',
                        default => throw $error,
                    };
                    Notification::make()->danger()->title($message)->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Saved')->send();
            });
    }
}
