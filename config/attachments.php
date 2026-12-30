<?php

use App\Models\Dba;
use App\Models\Issue;
use App\Models\Lead;
use App\Models\Order;
use App\Models\QuickNote;
use App\Models\Task;

return [
    /*
     * Public model-type identifiers accepted by attachment endpoints. Keeping
     * this allowlist avoids instantiating arbitrary classes from request data.
     */
    'models' => [
        'Dba' => Dba::class,
        'Issue' => Issue::class,
        'Lead' => Lead::class,
        'Order' => Order::class,
        'QuickNote' => QuickNote::class,
        'Task' => Task::class,
    ],

    'customer_models' => [
        'Dba' => Dba::class,
        'Lead' => Lead::class,
        'Order' => Order::class,
    ],
];
