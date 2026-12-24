<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Sales\Models\Contract;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Signatures and signed PDFs, on the private disk. Nothing here has a public address. */
final class ContractFiles
{
    public static function store(Contract $contract, string $name, string $bytes): string
    {
        $path = "contracts/{$contract->ulid}/{$name}";

        if (! self::disk()->put($path, $bytes)) {
            throw new RuntimeException("Could not store {$path}.");
        }

        return $path;
    }

    public static function read(string $path): ?string
    {
        return self::disk()->get($path);
    }

    public static function delete(string $path): void
    {
        self::disk()->delete($path);
    }

    private static function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
