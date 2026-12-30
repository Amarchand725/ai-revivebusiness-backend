<?php

namespace App\Repositories\Contracts;

use App\DTOs\RequestParams;

interface ServiceRepositoryContract extends BaseRepositoryContract
{
    // Add any model-specific methods here

    public function approveModel(int $serviceId): bool;
    
    /**
     * Get all services with eager-loaded relations.
     * Uses get() instead of chunking when pagination is disabled.
     *
     * @param RequestParams $params
     * @return mixed
     */
    public function getAllWithRelations(RequestParams $params);
}