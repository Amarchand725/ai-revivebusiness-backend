<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BusinessFormResource;
use App\Models\BusinessForm;
use App\Repositories\Contracts\BusinessFormRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class BusinessFormRepository extends BaseRepository implements BusinessFormRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(BusinessForm $model)
    {
        parent::__construct($model, BusinessFormResource::class);
    }

    /**
     * Get search callback for BusinessForm model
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