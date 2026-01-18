<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
    protected function mapApiRoutes()
{
    Route::prefix('api')
         ->middleware('api')  // ⚠️ مهم
         ->namespace($this->namespace)
         ->group(base_path('routes/api.php'));
}
}
