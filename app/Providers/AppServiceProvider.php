<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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

public function boot()
{
    if ($this->app->environment('production')) {
        URL::forceScheme('https');
    }

    Relation::morphMap([
        'book'       => \App\Models\Book::class,
        'stationery' => \App\Models\Stationery::class,
        'book_collection' => \App\Models\BookCollection::class,
    ]);
}
}
