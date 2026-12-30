<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BrandResource;
use App\Models\Brand;
use App\Repositories\Contracts\BrandRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BrandRepository extends BaseRepository implements BrandRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Brand $model)
    {
        parent::__construct($model, BrandResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload, ['payment_account_id', 'status']);
        $model->save();

        // attach payment account
        if (!empty($payload['payment_account_id'])) {
           $model->paymentAccounts()->attach($payload['payment_account_id']);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['payment_account_id', 'status']);
        $model->save();

        // attach payment account
        if (!empty($payload['payment_account_id'])) {
           $model->paymentAccounts()->sync($payload['payment_account_id']);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Brand model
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
