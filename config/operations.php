<?php

return [
    'force_https' => (bool) env('FORCE_HTTPS', false),
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'backups' => [
        'enabled' => (bool) env('BACKUPS_ENABLED', false),
        'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
        'directory' => env('BACKUP_DIRECTORY') ?: storage_path('app/backups'),
        'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
        'minimum_tables' => (int) env('BACKUP_MINIMUM_TABLES', 200),
    ],

    'health' => [
        'scheduler_grace_seconds' => (int) env('HEALTH_SCHEDULER_GRACE_SECONDS', 180),
        'queue_pending_warning' => (int) env('HEALTH_QUEUE_PENDING_WARNING', 100),
        'queue_oldest_warning_seconds' => (int) env('HEALTH_QUEUE_OLDEST_WARNING_SECONDS', 900),
        'failed_jobs_warning' => (int) env('HEALTH_FAILED_JOBS_WARNING', 1),
    ],
];
