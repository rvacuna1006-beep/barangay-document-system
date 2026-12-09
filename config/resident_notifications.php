<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Resident status notifications
    |--------------------------------------------------------------------------
    |
    | Status changes are queued so the counter workflow never waits on a
    | provider. Brevo is used for both transactional email and SMS.
    |
    */

    'enabled' => env('RESIDENT_NOTIFICATIONS_ENABLED', true),

    'channels' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('RESIDENT_NOTIFICATION_CHANNELS', 'sms,email')),
    ))),

    'statuses' => [
        'under_review',
        'needs_correction',
        'approved',
        'ready_for_release',
        'released',
        'rejected',
    ],

    'queue' => env('RESIDENT_NOTIFICATION_QUEUE', 'default'),

];