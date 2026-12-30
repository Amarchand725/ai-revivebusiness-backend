<?php

namespace App\Repositories\Contracts;

use App\Models\Order;

interface OrderRepositoryContract extends BaseRepositoryContract
{
    // Add any model-specific methods here
    public function storeOrderInvoiceModel(
        Order $order,
        array $payload
    );
}