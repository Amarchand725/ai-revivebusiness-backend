<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ServiceFormResource;
use App\Models\ServiceForm;
use Illuminate\Database\Eloquent\Builder;
use App\Repositories\Contracts\ServiceFormRepositoryContract;

class ServiceFormRepository extends BaseRepository implements ServiceFormRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ServiceForm $model)
    {
        parent::__construct($model, ServiceFormResource::class);
    }

    /**
     * Get search callback for ServiceForm model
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