<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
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
        $appUrl = (string) config('app.url');
        if (app()->isProduction() || str_starts_with(strtolower($appUrl), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request): array {
            $ip = (string) $request->ip();
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by('login:account-ip:'.hash('sha256', $email.'|'.$ip)),
                Limit::perMinutes(10, 20)->by('login:ip:'.hash('sha256', $ip)),
            ];
        });
    }
}
