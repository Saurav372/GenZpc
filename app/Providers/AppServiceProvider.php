<?php

namespace App\Providers;

use App\GoogleIdentity;
use App\IdentityGateway;
use App\MailGateway;
use App\NotificationGateway;
use App\WhatsAppGateway;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();
        $this->app->bind(NotificationGateway::class, MailGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $client = config('services.google.client_id');
        if (is_string($client) && preg_match('/^[a-zA-Z0-9_-]+\.apps\.googleusercontent\.com$/D', $client)) {
            $this->app->singleton(IdentityGateway::class, fn () => new GoogleIdentity($client));
        }
        $settings = config('services.whatsapp');
        if (WhatsAppGateway::configured($settings) && config('foundation.execution_mode') === 'shared_cron') {
            $this->app->singleton('foundation.whatsapp', fn () => new WhatsAppGateway($settings));
        }
    }
}
