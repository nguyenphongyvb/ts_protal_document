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
        $this->app->bind(
            \App\Contracts\ThirdPartyExchanges\ThirdPartySyncDataConstract::class,
            \App\Services\GoogleShopping\MerchantApiProductService::class
        );
        $this->app->bind(
            \App\Contracts\KiotViet\KiotVietSyncProductServiceConstract::class,
            \App\Services\KiotViet\KiotVietSyncProductService::class
        );
        $this->app->bind(
            \App\Contracts\KiotViet\KiotVietImageServiceConstract::class,
            \App\Services\KiotViet\KiotVietImageService::class
        );
        $this->app->bind(
            \App\Contracts\KiotViet\KiotVietSyncCategoryServiceConstract::class,
            \App\Services\KiotViet\KiotVietSyncCategoryService::class
        );
        $this->app->bind(
            \App\Contracts\KiotViet\KiotVietWebHookServiceContract::class,
            \App\Services\KiotViet\KiotVietWebHookService::class
        );
        $this->app->bind(
            \App\Contracts\Product\ProductDetailServiceContract::class,
            \App\Services\Product\ProductDetailService::class
        );
        $this->app->bind(
            \App\Contracts\Product\ProductLv1ServiceContract::class,
            \App\Services\Product\ProductLv1Service::class
        );
        $this->app->bind(
            \App\Contracts\Product\ProductLv2ServiceContract::class,
            \App\Services\Product\ProductLv2Service::class
        );

        $this->app->bind(
            \App\Contracts\Sendo\SendoSyncCategoryServiceContract::class,
            \App\Services\Sendo\SendoSyncCategoryService::class
        );
        
        $this->app->bind(
            \App\Contracts\Sendo\SendoSyncProductServiceContract::class,
            \App\Services\Sendo\SendoSyncProductService::class
        );
        $this->app->bind(
            \App\Contracts\ViettelPost\ViettelPostCitiesServiceConstract::class,
            \App\Services\ViettelPost\ViettelPostgetCitiesService::class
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
