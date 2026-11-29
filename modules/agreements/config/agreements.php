<?php

return [
    'uploads' => [
        'disk' => env('AGREEMENTS_UPLOAD_DISK', 'local'),
    ],
    'retention' => [
        'signed_days' => (int) env('AGREEMENTS_RETENTION_SIGNED_DAYS', 2555),
        'policy_days' => (int) env('AGREEMENTS_RETENTION_POLICY_DAYS', 2555),
    ],
    'virus_scanner' => env('AGREEMENTS_VIRUS_SCANNER', 'fake'),
    'virus_scan_required' => (bool) env('AGREEMENTS_VIRUS_SCAN_REQUIRED', false),
    'clamav_binary' => env('AGREEMENTS_CLAMAV_BINARY', 'clamscan'),
];
