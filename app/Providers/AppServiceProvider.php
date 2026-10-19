<?php

namespace App\Providers;

use App\Models\BookingRequest;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        Paginator::defaultView('pagination.daisyui');

        // Extranet passwords (invitations, resets, profile): stricter in production.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()
            : Password::min(8));

        View::composer('layouts.app', function ($view) {
            $view->with(
                'pendingRequestsCount',
                auth()->check() ? BookingRequest::where('status', BookingRequest::STATUS_PENDING)->count() : 0,
            );
        });
    }
}
