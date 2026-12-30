<?php

namespace App\Repositories\Contracts;

use App\DTOs\RequestParams;

interface ServiceCategoryRepositoryContract extends BaseRepositoryContract
{
    // Add any model-specific methods here

    /**
     * Get all services with eager-loaded relations.
     * Uses get() instead of chunking when pagination is disabled.
     *
     * @param RequestParams $params
     * @return mixed
     */
    public function getAllWithRelations(RequestParams $params);
}