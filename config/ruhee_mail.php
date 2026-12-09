<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ruhee.work Mail Server Configuration
    |--------------------------------------------------------------------------
    |
    | Mail server settings for authenticating sender accounts and delivering
    | emails via mail.ruhee.work.
    |
    */
    'host' => env('RUHEE_MAIL_HOST', 'mail.ruhee.work'),
    'domain' => env('RUHEE_MAIL_DOMAIN', 'ruhee.work'),
    'enforce_domain' => filter_var(env('RUHEE_MAIL_ENFORCE_DOMAIN', true), FILTER_VALIDATE_BOOL),
    'local_domain' => env('RUHEE_MAIL_EHLO_DOMAIN', 'ruhee.work'),
    'timeout' => (int) env('RUHEE_MAIL_TIMEOUT', 20),

    'smtp' => [
        'auth' => 'Normal password',
        'primary' => [
            'port' => (int) env('RUHEE_SMTP_PORT', 465),
            'encryption' => env('RUHEE_SMTP_ENCRYPTION', 'ssl'),
        ],
        'fallback' => [
            'port' => (int) env('RUHEE_SMTP_FALLBACK_PORT', 587),
            'encryption' => env('RUHEE_SMTP_FALLBACK_ENCRYPTION', 'tls'),
        ],
        'ports' => [
            'ssl' => 465,
            'starttls' => 587,
            'none' => 25,
        ],
    ],

    'imap' => [
        'auth' => 'Normal password',
        'ports' => [
            'ssl' => 993,
            'starttls' => 143,
            'none' => 143,
        ],
    ],

    'pop3' => [
        'auth' => 'Normal password',
        'ports' => [
            'ssl' => 995,
            'starttls' => 110,
            'none' => 110,
        ],
    ],

    'limits' => [
        'max_to_recipients' => 10,
        'max_cc_recipients' => 10,
        'max_subject_length' => 200,
    ],
];
