<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use finfo;
use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\FileScanner;
use Finishing\Core\Support\ImageMemory;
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

        if (! ImageMemory::canHold($dimensions[0], $dimensions[1], self::MAX_EDGE)) {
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

    private function displayName(string $original, string $extension): string
    {
        $name = pathinfo(str_replace('\\', '/', $original), PATHINFO_FILENAME);
        $name = trim((string) preg_replace('/[\p{C}<>:"\/|?*]+/u', ' ', $name));

        return Str::limit($name === '' ? 'file' : $name, 100, '').'.'.$extension;
    }
}
