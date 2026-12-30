<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'onesignal' => [
        'app_id' => env('ONESIGNAL_APP_ID'),
        'rest_api_key' => env('ONESIGNAL_REST_API_KEY'),
    ],

    'third_party_lead' => [
        'username' => env('THIRD_PARTY_LEAD_USERNAME'),
        'password' => env('THIRD_PARTY_LEAD_PASSWORD'),
    ],

    'webhooks' => [
        'nmi' => [
            'secret' => env('NMI_WEBHOOK_SECRET'),
            'signature_header' => env('NMI_WEBHOOK_SIGNATURE_HEADER', 'Webhook-Signature'),
            'format' => 'nmi',
            'tolerance' => (int) env('NMI_WEBHOOK_TOLERANCE', 300),
        ],
        'esignature' => [
            'secret' => env('ESIGNATURE_WEBHOOK_SECRET'),
            'signature_header' => env('ESIGNATURE_WEBHOOK_SIGNATURE_HEADER', 'X-Webhook-Signature'),
            'timestamp_header' => env('ESIGNATURE_WEBHOOK_TIMESTAMP_HEADER'),
            'tolerance' => (int) env('ESIGNATURE_WEBHOOK_TOLERANCE', 300),
        ],
    ],

];
