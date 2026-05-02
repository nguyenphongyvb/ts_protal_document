<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class PurchaseFlowProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(
            \App\Contracts\Repositories\OrderOrderRepoContract::class,
            \App\Repositories\OrderOrderRepo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\OrderTransactionRepoContract::class,
            \App\Repositories\OrderTransactionRepo::class
        );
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
}
