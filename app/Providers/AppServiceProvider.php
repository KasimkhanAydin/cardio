<?php

namespace App\Providers;

use App\Models\LegalAct;
use App\Models\Protocol;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        // Короткие имена вместо имён классов в source_items.item_type.
        Relation::enforceMorphMap([
            'protocol' => Protocol::class,
            'legal_act' => LegalAct::class,
            'user' => User::class,
        ]);
    }
}
