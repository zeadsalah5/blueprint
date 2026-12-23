<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use finfo;
use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\FileScanner;
use Finishing\Crm\Data\LeadFileDraft;
use Finishing\Crm\Exceptions\RejectedUpload;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Crm\Support\DraftFiles;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image;
use Throwable;

/**
 * Checks one visitor's file and parks it on the private disk.
 *
 * The type comes from the bytes, never from the name or the browser. An image
 * is then decoded and written again through GD, which drops anything hidden
 * after the image data and the photo's GPS position with it. A PDF cannot be
 * rebuilt that way, so it is kept as sent and only ever offered as a download.
 */
final class StoreDraftFile implements Action
{
    /** Plenty to read a floor plan by, and a phone photo is far larger. */
    private const int MAX_EDGE = 2400;

    private const array EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    public function __construct(
        private readonly FileScanner $scanner,
        private readonly QuoteFormSettings $settings,
    ) {}

    public function handle(string $path, string $originalName): LeadFileDraft
    {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $extension = self::EXTENSIONS[$mime] ?? null;

        if ($extension === null
            || ! in_array($extension, DraftFiles::normaliseTypes($this->settings->upload_extensions), true)) {
            throw RejectedUpload::type();
        }

        // The original, not the rebuilt copy: a scanner has to see what was
        // actually sent.
        $scan = $this->scanner->scan($path);

        if (! $scan->isSafeToKeep()) {
            throw RejectedUpload::infected();
        }

        $id = (string) Str::ulid();
        $target = DraftFiles::DIRECTORY.'/'.$id.'.'.$extension;
        $disk = DraftFiles::disk();
        $disk->makeDirectory(DraftFiles::DIRECTORY);

        if ($extension === 'pdf') {
            $disk->put($target, (string) file_get_contents($path));
        } else {
            $this->rebuildImage($path, $disk->path($target));
        }

        return new LeadFileDraft(
            id: $id,
            name: $this->displayName($originalName, $extension),
            extension: $extension,
            size: $disk->size($target),
            scan: $scan,
        );
    }

    private function rebuildImage(string $from, string $to): void
    {
        $dimensions = @getimagesize($from);

        if ($dimensions === false) {
            throw RejectedUpload::unreadable();
        }

        // A tiny file can declare enormous dimensions, and decoding it would
        // exhaust the server's memory. That is a fatal error, not an
        // exception, so it has to be refused before GD is asked.
        if ($this->memoryNeeded($dimensions[0], $dimensions[1]) > $this->memoryFree()) {
            throw RejectedUpload::dimensions();
        }

        try {
            Image::useImageDriver(ImageDriver::Gd)
                ->loadFile($from)
                ->fit(Fit::Max, self::MAX_EDGE, self::MAX_EDGE)
                ->save($to);
        } catch (Throwable) {
            DraftFiles::disk()->delete(DraftFiles::DIRECTORY.'/'.basename($to));

            throw RejectedUpload::unreadable();
        }
    }

    /** GD holds about five bytes a pixel, and rotating a photo holds it twice. */
    private function memoryNeeded(int $width, int $height): int
    {
        return $width * $height * 5 * 2 + self::MAX_EDGE * self::MAX_EDGE * 5;
    }

    private function memoryFree(): int
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return ($limit <= 0 ? 512 * 1024 * 1024 : $limit) - memory_get_usage(true);
    }

    private function displayName(string $original, string $extension): string
    {
        $name = pathinfo(str_replace('\\', '/', $original), PATHINFO_FILENAME);
        $name = trim((string) preg_replace('/[\p{C}<>:"\/|?*]+/u', ' ', $name));

        return Str::limit($name === '' ? 'file' : $name, 100, '').'.'.$extension;
    }
}
