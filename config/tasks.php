<?php

return [
    'defaults' => [
        'responsible_email' => env('TASK_DEFAULT_RESPONSIBLE_EMAIL'),

        'observers_emails' => array_filter(
            array_map(
                'trim',
                explode(',', env('TASK_DEFAULT_OBSERVERS_EMAILS', ''))
            )
        ),

        'assignees_emails' => array_filter(
            array_map(
                'trim',
                explode(',', env('TASK_DEFAULT_ASSIGNEES_EMAILS', ''))
            )
        ),
    ],
];
