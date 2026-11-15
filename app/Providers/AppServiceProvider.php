<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        Paginator::useBootstrapFive();
        View::composer('layouts.participant', function ($view): void {
            $user = request()->user();
            $view->with('headerNotifications', $user->inAppNotifications()
                ->orderByRaw('dibaca_pada IS NOT NULL')->latest()->limit(10)->get());
            $view->with('unreadNotificationCount', $user->inAppNotifications()->whereNull('dibaca_pada')->count());
        });

    }
}
