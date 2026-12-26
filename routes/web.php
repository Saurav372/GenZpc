<?php

use App\AdminExportService;
use App\Http\Controllers\BuildController;
use App\Http\Controllers\CatalogueAdminController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StorefrontInboxController;
use App\Http\Middleware\AuthenticatedSession;
use App\Recovery;
use App\Sessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::domain(config('foundation.staff'))->prefix('staff')->group(function () {
    Route::view('/', 'staff');
    Route::get('csrf', fn () => ['csrf' => csrf_token()]);
    Route::post('login', [StaffController::class, 'login'])->middleware('throttle:8,1');
    Route::middleware(AuthenticatedSession::class)->group(function () {
        Route::get('catalogue', [CatalogueAdminController::class, 'index']);
        Route::get('catalogue/images/{name}', [CatalogueAdminController::class, 'image'])->where('name', '[a-f0-9-]{36}\.webp');
        Route::post('catalogue/{operation}', [CatalogueAdminController::class, 'change']);
        Route::get('session', [StaffController::class, 'status']);
        Route::post('activity', [StaffController::class, 'status']);
        Route::post('logout', [Sessions::class, 'end']);
        foreach (['provider', 'create', 'change', 'grant', 'setting'] as $action) {
            Route::post($action, [GovernanceController::class, $action]);
        }
        Route::get('settings', [GovernanceController::class, 'settings']);
        Route::get('health', [GovernanceController::class, 'health']);
        Route::get('audit', [GovernanceController::class, 'audit']);
        Route::get('exports/{reference}', function (string $reference, Request $r, AdminExportService $exports) {
            return $exports->download($r->user('staff'), $reference);
        })->whereUuid('reference');
        Route::post('recovery/open', [Recovery::class, 'open']);
        Route::post('recovery/review', [Recovery::class, 'review']);
    });
});
Route::domain(config('foundation.customer'))->prefix('account')->group(function () {
    Route::view('/', 'account');
    Route::get('csrf', fn () => ['csrf' => csrf_token()]);
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('challenge', [CustomerController::class, 'challenge'])->middleware(AuthenticatedSession::class.':challenge');
        foreach (['register', 'login', 'reset', 'google', 'mobile'] as $action) {
            Route::post($action, [CustomerController::class, $action]);
        }
        foreach (['prove', 'complete'] as $action) {
            Route::post('recovery/'.$action, [Recovery::class, $action]);
        }
        Route::middleware(AuthenticatedSession::class)->group(function () {
            Route::post('link', [CustomerController::class, 'link']);
            Route::post('codes', [CustomerController::class, 'codes']);
            Route::post('logout', [Sessions::class, 'end']);
        });
    });
    Route::get('profile', [CustomerController::class, 'profile'])->middleware(AuthenticatedSession::class);
});
Route::domain(config('foundation.customer'))->controller(CatalogueController::class)->group(function () {
    Route::get('/', 'index');
    Route::middleware('throttle:80,1')->group(function () {
        Route::match(['get', 'post'], 'shopping', [BuildController::class, 'lists']);
        Route::post('builds', [BuildController::class, 'save']);
        Route::post('builds/{id}/decision', [BuildController::class, 'decide'])->whereNumber('id');
        Route::get('quotes/{reference}/pdf', [BuildController::class, 'pdf'])->whereUuid('reference');
        Route::get('quotes/{reference}', [BuildController::class, 'shared'])->whereUuid('reference');
    });
    Route::post('build-inquiries', [StorefrontInboxController::class, 'inquiry'])->middleware('throttle:5,1');
    Route::post('newsletter', [StorefrontInboxController::class, 'subscribe'])->middleware('throttle:5,1');
    Route::get('catalogue.xml', 'feed');
    Route::get('products/{variant}', 'index')->whereNumber('variant');
    Route::get('images/{name}', 'image')->where('name', '[a-f0-9-]{36}\.webp');
    Route::post('restock/{variant}', 'subscribe')->whereNumber('variant')->middleware('throttle:8,1');
    Route::match(['get', 'post'], 'unsubscribe/{id}', 'unsubscribe')->whereNumber('id')->name('restock.stop');
    Route::post('reviews/{product}', 'review')->whereNumber('product')->middleware([AuthenticatedSession::class, 'throttle:5,1']);
});
