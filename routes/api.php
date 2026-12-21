<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::domain(config('foundation.api'))->post('v1/webhooks/{code}', WebhookController::class)->where('code', '[a-z0-9_-]{1,64}')->middleware('throttle:120,1')->name('api.webhook');
