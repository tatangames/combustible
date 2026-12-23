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
        // Los PDF grandes (mpdf) superan el límite por defecto de PCRE (1,000,000)
        ini_set('pcre.backtrack_limit', '50000000');
    }
}
