<?php

namespace App\Providers;

use App\Services\PlatformSettingsService;
use Illuminate\Support\Facades\View;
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
        View::composer(['welcome', 'auth.login', 'layouts.app'], function ($view): void {
            $view->with('registrationOpen', auth()->guest() && app(PlatformSettingsService::class)->get('registration_open', '1') === '1');
        });
    }
}
