<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Notification;
use Illuminate\Support\Facades\View;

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
        // Compteur de la cloche : partagé avec la navbar uniquement
       View::composer('partials.navbar', function ($vue) {
        $nbNotificationsNonLues = auth()->check()
        ? Notification::where('utilisateur_id', auth()->id())->where('lue', false)->count()
        : 0;

    $vue->with('nbNotificationsNonLues', $nbNotificationsNonLues);
       });
    }
}
