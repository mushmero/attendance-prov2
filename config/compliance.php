<?php

declare(strict_types=1);

return [
    'activity_log_retention_days' => (int) env('COMPLIANCE_ACTIVITY_LOG_RETENTION_DAYS', 365),
    'device_metadata_retention_days' => (int) env('COMPLIANCE_DEVICE_METADATA_RETENTION_DAYS', 180),
    'device_offline_threshold_minutes' => (int) env('COMPLIANCE_DEVICE_OFFLINE_THRESHOLD_MINUTES', 15),
];
