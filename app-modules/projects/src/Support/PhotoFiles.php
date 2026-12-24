<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Finishing\Projects\Models\ReportPhoto;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image;

/**
 * Photos of the inside of people's homes: on the private disk, with no public
 * address. Only two sizes are kept, because the host's space is small.
 */
final class PhotoFiles
{
    public const array SIZES = [400, 1600];

    /** Named after the phone's id: sending the same photo again overwrites it. */
    public static function store(string $projectUlid, string $clientId, string $source): void
    {
        $disk = self::disk();
        $disk->makeDirectory("projects/{$projectUlid}");

        foreach (self::SIZES as $size) {
            Image::useImageDriver(ImageDriver::Gd)->loadFile($source)
                ->fit(Fit::Max, $size, $size)->format('webp')->quality(78)
                ->save(Storage::disk('local')->path(self::path($projectUlid, $clientId, $size)));
        }
    }

    public static function read(ReportPhoto $photo, int $size): ?string
    {
        return self::disk()->get(self::path($photo->project->ulid, $photo->client_id, $size));
    }

    public static function path(string $projectUlid, string $clientId, int $size): string
    {
        return "projects/{$projectUlid}/{$clientId}-{$size}.webp";
    }

    private static function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
