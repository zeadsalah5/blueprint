<?php

declare(strict_types=1);

return [
    /*
     * Where backups go: a disk from config/filesystems.php. `backups` is a
     * folder on this same server, which survives a bad deploy but not the loss
     * of the server. Set it to `s3` once there is an off-site bucket.
     */
    'disk' => env('BACKUP_DISK', 'backups'),

    /*
     * Encrypts every backup, since each holds customers' names and phones.
     * `php artisan backup:key` makes one. Keep a copy somewhere that is not
     * this server: without it no backup can be opened.
     */
    'key' => env('BACKUP_KEY'),

    /* Daily copies kept, and after that the first of each month. */
    'keep_days' => 14,
    'keep_months' => 6,

    /* Kept as empty tables: they rebuild themselves, and sessions are private. */
    'structure_only' => ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches'],

    /* Folders of storage/app that hold files nobody can recreate. */
    'folders' => ['public', 'private'],
    'skip' => ['private/livewire-tmp', 'private/lead-drafts'],
];
