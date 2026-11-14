<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pengguna yang sedang masuk tersedia sebagai $u di semua tampilan.
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $view->with('u', auth()->user());
        });
    }
}
