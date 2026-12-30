<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BrandPaymentAccountResource;
use App\Models\BrandPaymentAccount;
use App\Repositories\Contracts\BrandPaymentAccountRepositoryContract;

class BrandPaymentAccountRepository extends BaseRepository implements BrandPaymentAccountRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(BrandPaymentAccount $model)
    {
        parent::__construct($model, BrandPaymentAccountResource::class);
    }

    /**
     * Get search callback for BrandPaymentAccount model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        };
    }
}