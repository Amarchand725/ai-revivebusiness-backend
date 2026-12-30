<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionRepository extends BaseRepository implements SubscriptionRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Subscription $model)
    {
        parent::__construct($model, SubscriptionResource::class);
    }

    /**
     * Get search callback for Subscription model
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