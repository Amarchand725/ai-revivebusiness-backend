<?php

namespace App\Repositories\Contracts;
use Illuminate\Database\Eloquent\Model;

interface PaymentRepositoryContract extends BaseRepositoryContract
{
    // Add any model-specific methods here

    public function updateStatus(Model $model, array $payload);
}