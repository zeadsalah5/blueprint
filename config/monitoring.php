<?php

declare(strict_types=1);

return [
    /* Who is told when the site breaks. Empty means nobody is mailed. */
    'alert_email' => env('ALERT_EMAIL'),

    /*
     * Whether /up also fails when the cron or the backups have stopped. On for
     * production; off elsewhere, where neither runs.
     */
    'check_jobs' => (bool) env('HEALTH_CHECK_JOBS', false),
];
