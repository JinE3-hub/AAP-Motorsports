<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Backstop for trustProxies: if a request for the public hostname reaches us without
        // X-Forwarded-Proto we must still emit https:// links, or the browser blocks our CSS
        // and JS as mixed content. Scoped by host so hitting IIS straight over http on the
        // LAN (192.168.0.113:83, which has no TLS listener) keeps working.
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (str_starts_with((string) config('app.url'), 'https://')
            && $appHost === request()->getHost()) {
            URL::forceScheme('https');
        }
    }
}
