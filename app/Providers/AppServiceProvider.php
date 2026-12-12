<?php

namespace App\Providers;

use App\Connectors\Tango\SqlServerTangoDatabase;
use App\Connectors\Tango\TangoDatabase;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TangoDatabase::class, SqlServerTangoDatabase::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        config(['sanctum.guard' => []]);
    }
}
