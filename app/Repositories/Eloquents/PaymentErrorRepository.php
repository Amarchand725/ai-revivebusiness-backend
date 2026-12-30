<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\PaymentErrorResource;
use App\Models\PaymentError;
use App\Repositories\Contracts\PaymentErrorRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class PaymentErrorRepository extends BaseRepository implements PaymentErrorRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(PaymentError $model)
    {
        parent::__construct($model, PaymentErrorResource::class);
    }

    /**
     * Get search callback for PaymentError model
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