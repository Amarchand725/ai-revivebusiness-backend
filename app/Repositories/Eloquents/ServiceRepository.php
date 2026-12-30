<?php

namespace App\Repositories\Eloquents;

use App\DTOs\RequestParams;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Models\Status;
use App\QueryBuilder\QueryBuilder;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ServiceRepository extends BaseRepository implements ServiceRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Service $model)
    {
        parent::__construct($model, ServiceResource::class);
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

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload);
        $model->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function approveModel(int $serviceId): bool
    {
        return $this->model::where('id', $serviceId)
            ->update([
                'is_approved' => true,
            ]);
    }

    /**
     * Get search callback for Service model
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