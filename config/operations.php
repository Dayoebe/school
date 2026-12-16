<?php

return [
    'health' => [
        'scheduler_grace_seconds' => (int) env('HEALTH_SCHEDULER_GRACE_SECONDS', 180),
        'queue_pending_warning' => (int) env('HEALTH_QUEUE_PENDING_WARNING', 100),
        'queue_oldest_warning_seconds' => (int) env('HEALTH_QUEUE_OLDEST_WARNING_SECONDS', 900),
        'failed_jobs_warning' => (int) env('HEALTH_FAILED_JOBS_WARNING', 1),
    ],
];
