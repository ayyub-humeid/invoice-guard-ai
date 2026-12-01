<?php

namespace App\Providers;

use App\Models\GoodsReceivedLine;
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
        // The stock ledger stores this alias, not the class name, in source_type.
        Relation::morphMap(['grn_line' => GoodsReceivedLine::class]);
    }
}
