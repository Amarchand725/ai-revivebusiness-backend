<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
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
        Schema::defaultStringLength(191);

        $dashboardModels = [
            \App\Models\Lead::class,
            \App\Models\Meeting::class,
            \App\Models\Order::class,
            \App\Models\LogEntityStatus::class,
            \App\Models\EntityRelationship::class,
            \App\Models\Dba::class,
            \App\Models\Status::class,
            \App\Models\Team::class,
        ];

        foreach ($dashboardModels as $model) {
            $invalidate = fn () => app(\App\Services\DashboardCacheService::class)->invalidateAfterCommit();
            $model::saved($invalidate);
            $model::deleted($invalidate);
            if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model))) {
                $model::restored($invalidate);
            }
        }
    }
}
