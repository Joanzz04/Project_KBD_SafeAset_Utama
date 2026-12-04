<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Prioritaskan file tampilan dari folder frontend/views di atas resources/views
        View::prependLocation(base_path('../frontend/views'));
    }
}