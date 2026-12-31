<?php

declare(strict_types=1);

namespace Finishing\Core\Actions;

use Finishing\Core\Contracts\HasPublicImages;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Notes a public image's own size on its media row, so nothing makes, or
 * offers a browser, a copy larger than the original.
 */
final class MeasureImage implements Action
{
    public function handle(Media $media): bool
    {
        if (! is_a((string) $media->model_type, HasPublicImages::class, true)) {
            return false;
        }

        $bytes = Storage::disk($media->disk)->get($media->getPathRelativeToRoot());
        $size = $bytes === null ? false : @getimagesizefromstring($bytes);

        if ($size === false) {
            return false;
        }

        $media->setCustomProperty('width', $size[0])->setCustomProperty('height', $size[1]);

        // Quietly: an ordinary save would queue the conversions again.
        return $media->saveQuietly();
    }
}
