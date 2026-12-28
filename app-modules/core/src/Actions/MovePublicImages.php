<?php

declare(strict_types=1);

namespace Finishing\Core\Actions;

use Finishing\Core\Contracts\HasPublicImages;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Moves the public site's images off the private disk, where a visitor's
 * browser cannot reach them. The panel used to upload there because the
 * application's default disk is private, as it has to be for everything else.
 *
 * Only models that promise public images: a customer's own files are on the
 * same disk and stay there. Running it twice does nothing the second time.
 */
final class MovePublicImages implements Action
{
    /** @return int how many images were moved */
    public function handle(): int
    {
        $private = Storage::disk('local');
        $public = Storage::disk('public');
        $moved = 0;

        foreach (Media::query()->where('disk', 'local')->orderBy('id')->get() as $media) {
            if (! is_a((string) $media->model_type, HasPublicImages::class, true)) {
                continue;
            }

            $folder = dirname($media->getPathRelativeToRoot());
            $files = $private->allFiles($folder);

            foreach ($files as $file) {
                $stream = $private->readStream($file);

                if ($stream === null || ! $public->writeStream($file, $stream) || $public->size($file) !== $private->size($file)) {
                    throw new RuntimeException("Could not copy {$file} to the public disk.");
                }
            }

            // A row whose file is already gone is left as it is.
            if ($files === []) {
                continue;
            }

            // The query, not the model: saving it would queue the conversions again.
            Media::query()->whereKey($media->getKey())->update(['disk' => 'public', 'conversions_disk' => 'public']);
            $private->deleteDirectory($folder);
            $moved++;
        }

        return $moved;
    }
}
