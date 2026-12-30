<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ServicePlanResource;
use App\Models\ServicePlan;
use App\Repositories\Contracts\ServicePlanRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ServicePlanRepository extends BaseRepository implements ServicePlanRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ServicePlan $model)
    {
        parent::__construct($model, ServicePlanResource::class);
    }

    /**
     * Get search callback for ServicePlan model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}