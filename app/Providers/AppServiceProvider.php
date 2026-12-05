<?php

namespace App\Providers;

use App\Models\LegalAct;
use App\Models\Protocol;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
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
        // Русские названия месяцев в датах: «5 декабря».
        Carbon::setLocale(config('app.locale'));

        // Короткие имена вместо имён классов в source_items.item_type.
        Relation::enforceMorphMap([
            'protocol' => Protocol::class,
            'legal_act' => LegalAct::class,
            'user' => User::class,
        ]);

        // Плашка «демо-данные» на всех страницах, пока в базе есть демо-записи.
        View::composer('layouts.app', function ($view): void {
            $view->with('siteHasDemo', Protocol::query()->where('is_demo', true)->exists()
                || LegalAct::query()->where('is_demo', true)->exists());
        });
    }
}
