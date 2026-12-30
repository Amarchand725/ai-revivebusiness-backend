<?php

return [
    /*
     * Grant a profile permission to a new role to reuse its dashboard without
     * changing controller or frontend code. Scope controls record visibility.
     */
    'profiles' => [
        'team-sales' => [
            'permission' => 'dashboard-view-team-sales',
            'scope' => 'team',
            'roles' => ['Sales lead', 'Sales Lead'],
        ],
        'personal-sales' => [
            'permission' => 'dashboard-view-personal-sales',
            'scope' => 'self',
            'roles' => ['Sales', 'Lead Gen'],
        ],
        'personal-closer' => [
            'permission' => 'dashboard-view-personal-closer',
            'scope' => 'self',
            'roles' => ['Closer'],
        ],
        'dba' => [
            'permission' => 'dashboard-view-dba',
            'scope' => 'self',
            'roles' => ['Operations User'],
        ],
    ],

    // Unknown roles receive a minimal, self-scoped dashboard, never all data.
    'default_type' => 'dba',
];
