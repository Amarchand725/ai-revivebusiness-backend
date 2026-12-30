<?php

return [
    'meeting_event_webhook_api' => 'https://e8ce90478ecb385ae.techheads.io/webhook/0db5b9fa-597c-40cb-8d2a-45a9bf701017',
    'e_sign_base_url' => env('E_SIGN_BASE_URL', 'https://esignatures.com/api'),
    'e_sign_secret_token' => env('E_SIGN_SECRET_TOKEN', '027391be-37b4-406a-83fd-cf8f165e5957'),
    'payment_url' => env('PAYMENT_URL'),
    'payment_thank_you_page_url' => env('PAYMENT_THANK_YOU_PAGE_URL'),
    'website_lead_assignee_email' => env('WEBSITE_LEAD_ASSIGNEE_EMAIL'),
    'direct_account_id' => env('DIRECT_ACCOUNT_ID'),

    // Space separated origins allowed to embed the hosted invoice page (the
    // brand websites). Empty = no framing, the app-wide SAMEORIGIN applies.
    'payment_frame_ancestors' => env('PAYMENT_FRAME_ANCESTORS', ''),
];
