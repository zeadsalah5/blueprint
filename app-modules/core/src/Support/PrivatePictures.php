<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

use finfo;
use Finishing\Core\Contracts\FileScanner;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image;
use Throwable;

/** Pictures from outside, kept on the private disk with no public address, and drawn again from their pixels. */
final class PrivatePictures
{
    public function __construct(private readonly FileScanner $scanner) {}

    /**
     * False when it is not a picture that can be kept. Nothing is left behind then.
     *
     * @param  array<string, int>  $copies  Path of each copy, and the length of its longest edge.
     */
    public function store(string $source, array $copies): bool
    {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($source);
        $size = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? @getimagesize($source) : false;

        if ($copies === [] || $size === false || ! ImageMemory::canHold($size[0], $size[1], max($copies)) || ! $this->scanner->scan($source)->isSafeToKeep()) {
            return false;
        }

        try {
            foreach ($copies as $path => $edge) {
                self::disk()->makeDirectory(dirname($path));
                Image::useImageDriver(ImageDriver::Gd)->loadFile($source)
                    ->fit(Fit::Max, $edge, $edge)->format('webp')->quality(80)
                    ->save(Storage::disk('local')->path($path));
            }
        } catch (Throwable $failure) {
            report($failure);
            $this->delete(array_keys($copies));

            return false;
        }

        return true;
    }

    public function read(string $path): ?string
    {
        return self::disk()->get($path);
    }

    /**
     * @param  list<string>  $paths
     */
    public function delete(array $paths): void
    {
        self::disk()->delete($paths);
    }

    private static function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
