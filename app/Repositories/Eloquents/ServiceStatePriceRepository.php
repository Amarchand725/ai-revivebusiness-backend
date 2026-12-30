<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ServiceStatePriceResource;
use App\Models\ServiceStatePrice;
use App\Repositories\Contracts\ServiceStatePriceRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ServiceStatePriceRepository extends BaseRepository implements ServiceStatePriceRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ServiceStatePrice $model)
    {
        parent::__construct($model, ServiceStatePriceResource::class);
    }

    /**
     * Get search callback for ServiceStatePrice model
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
