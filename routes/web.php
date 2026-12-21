<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\StaffController;
use App\Http\Middleware\AuthenticatedSession;
use App\Recovery;
use App\Sessions;
use Illuminate\Support\Facades\Route;

Route::domain(config('foundation.staff'))->prefix('staff')->group(function () {
    Route::view('/', 'staff');
    Route::get('csrf', fn () => ['csrf' => csrf_token()]);
    Route::post('login', [StaffController::class, 'login'])->middleware('throttle:8,1');
    Route::middleware(AuthenticatedSession::class)->group(function () {
        Route::get('session', [StaffController::class, 'status']);
        Route::post('activity', [StaffController::class, 'status']);
        Route::post('logout', [Sessions::class, 'end']);
        foreach (['provider', 'create', 'change', 'grant', 'setting'] as $action) {
            Route::post($action, [GovernanceController::class, $action]);
        }
        Route::get('settings', [GovernanceController::class, 'settings']);
        Route::get('health', [GovernanceController::class, 'health']);
        Route::get('audit', [GovernanceController::class, 'audit']);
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
Route::view('/', 'welcome')->domain(config('foundation.customer'));
