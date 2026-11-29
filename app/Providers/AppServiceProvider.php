<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Modules\Core\Impersonation::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer(['layouts.app','auth.login'],function($view){
            $values=\App\Modules\Core\Models\Setting::whereIn('key',['app_name','institution_name'])->pluck('value','key');
            $view->with('branding',['app_name'=>$values['app_name']??'SIMKO','institution_name'=>$values['institution_name']??'Fakultas Teknik Universitas Pancasila']);
        });
    }
}
