<?php

namespace App\Repositories\Eloquents;

use App\DTOs\RequestParams;
use App\Http\Resources\ServiceCategoryResource;
use App\Models\ServiceCategory;
use App\QueryBuilder\QueryBuilder;
use App\Repositories\Contracts\ServiceCategoryRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ServiceCategoryRepository extends BaseRepository implements ServiceCategoryRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ServiceCategory $model)
    {
        parent::__construct($model, ServiceCategoryResource::class);
    }

    public function getAllWithRelations(RequestParams $params)
    {
        if (!empty($this->defaultRelations)) {
            $params->relations = array_merge($params->relations, $this->defaultRelations);
        }

        if ($params->search !== null && $params->searchCallback === null) {
            $params->searchCallback = $this->getSearchCallback();
        }

        $baseQuery = $this->applyCustomFilters($this->model->newQuery());

        $query = (new QueryBuilder($baseQuery, $params))->apply();

        $result = $params->paginate
            ? $query->paginate($params->perPage)
            : $query->get();

        return $this->resource
            ? $this->resource::collection($result)
            : $result;
    }

    /**
     * Get search callback for ServiceCategory model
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
        if (request()->filled('status')) {
            $query->whereHas('status', function ($q) {
                $q->where('name', request('status'));
            });
        }
        return $query;
    }
}