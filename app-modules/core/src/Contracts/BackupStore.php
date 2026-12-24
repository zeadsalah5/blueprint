<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

/**
 * Where backups are kept (ADR 24).
 *
 * It moves files and knows nothing about what is in them; they are already
 * encrypted by the time they get here.
 */
interface BackupStore
{
    /** Copies a local file in, under this name. */
    public function put(string $name, string $localPath): void;

    /** Copies a stored file out to a local path. */
    public function get(string $name, string $localPath): void;

    public function has(string $name): bool;

    /**
     * Names under a prefix, sorted.
     *
     * @return list<string>
     */
    public function names(string $prefix): array;

    public function delete(string $name): void;
}
