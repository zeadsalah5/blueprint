<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Creates and stores database and media backups.
 *
 * ADR 23/24: spatie/laravel-backup shells out to mysqldump through proc_open,
 * which the shared host disables. The default driver writes the dump from PHP
 * using the existing PDO connection. On a VPS a driver that calls mysqldump
 * directly can be bound instead.
 */
interface BackupStore
{
    /**
     * Produce a database dump and store it. Returns the stored path.
     */
    public function backupDatabase(): string;

    /**
     * Store the media directory. Returns the stored path, or null when the
     * driver delegates media to the host's own backups.
     */
    public function backupMedia(): ?string;

    /**
     * List available backups, newest first.
     *
     * @return list<array{path: string, bytes: int, created_at: string}>
     */
    public function list(): array;

    /**
     * Delete backups older than the retention window. Returns how many went.
     */
    public function prune(int $keepDays): int;
}
