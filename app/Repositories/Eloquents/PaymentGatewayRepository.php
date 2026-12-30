<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\PaymentGatewayResource;
use App\Models\PaymentGateway;
use App\Repositories\Contracts\PaymentGatewayRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class PaymentGatewayRepository extends BaseRepository implements PaymentGatewayRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(PaymentGateway $model)
    {
        parent::__construct($model, PaymentGatewayResource::class);
    }

    /**
     * Get search callback for PaymentGateway model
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