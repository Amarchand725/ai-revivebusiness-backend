<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\PaymentTypeResource;
use App\Models\PaymentType;
use App\Repositories\Contracts\PaymentTypeRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class PaymentTypeRepository extends BaseRepository implements PaymentTypeRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(PaymentType $model)
    {
        parent::__construct($model, PaymentTypeResource::class);
    }

    /**
     * Get search callback for PaymentType model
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