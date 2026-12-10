<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Allowed Registration Email Domains
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of email domains allowed to self-register (e.g.
    | "company.com,subsidiary.com"). Leave empty to allow any domain.
    |
    */
    'allowed_email_domains' => array_values(array_filter(array_map(
        fn (string $domain): string => strtolower(trim($domain)),
        explode(',', (string) env('HELPDESK_ALLOWED_EMAIL_DOMAINS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | SLA Targets (in hours) per Ticket Priority
    |--------------------------------------------------------------------------
    */
    'sla' => [
        'urgent' => [
            'response_hours' => 1,
            'resolution_hours' => 4,
        ],
        'high' => [
            'response_hours' => 4,
            'resolution_hours' => 24,
        ],
        'medium' => [
            'response_hours' => 8,
            'resolution_hours' => 48,
        ],
        'low' => [
            'response_hours' => 24,
            'resolution_hours' => 72,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Canned Responses for IT Staff
    |--------------------------------------------------------------------------
    */
    'canned_responses' => [
        [
            'label' => 'Investigating Issue',
            'content' => 'Thank you for reporting this issue. Our IT team is currently investigating and will update you shortly.',
        ],
        [
            'label' => 'Need More Info',
            'content' => 'Could you please provide additional details or a screenshot of the error message so we can diagnose this faster?',
        ],
        [
            'label' => 'Restart & Clear Cache',
            'content' => 'Please try restarting your device and clearing your browser cache, then let us know if the issue persists.',
        ],
        [
            'label' => 'Resolved Confirmation',
            'content' => 'We have applied a fix for this issue. Please verify on your end and let us know if everything is working as expected.',
        ],
    ],

];
