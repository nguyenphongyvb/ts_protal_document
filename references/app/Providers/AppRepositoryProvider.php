<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppRepositoryProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(
            \App\Contracts\Repositories\BaseRepoContract::class,
            \App\Repositories\BaseRepo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ProductRepoContract::class,
            \App\Repositories\ProductRepo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ProductLv1RepoContract::class,
            \App\Repositories\ProductLv1Repo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ProductLv2RepoContract::class,
            \App\Repositories\ProductLv2Repo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SendoCategoryQueueRepoContract::class,
            \App\Repositories\SendoCategoryQueueRepo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SendoCategoryRepoContract::class,
            \App\Repositories\SendoCategoryRepo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SendoAttributeRepoContract::class,
            \App\Repositories\SendoAttributeRepo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SendoAttributeValueRepoContract::class,
            \App\Repositories\SendoAttributeValueRepo::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SendoSyncWithLv3CategoryRepoContract::class,
            \App\Repositories\SendoSyncWithLv3CategoryRepo::class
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
