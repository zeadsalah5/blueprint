<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Crm\Data\LeadFileDraft;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Where a visitor's files wait between being chosen and the form being sent.
 *
 * The private disk: nothing here has a public URL, before or after submission.
 */
final class DraftFiles
{
    public const string DISK = 'local';

    public const string DIRECTORY = 'lead-drafts';

    public const int MAX_FILES = 10;

    /** Everything the form can be set to accept. */
    public const array TYPES = ['jpg', 'png', 'webp', 'pdf'];

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    public static function path(LeadFileDraft $draft): string
    {
        return self::DIRECTORY.'/'.$draft->id.'.'.$draft->extension;
    }

    public static function delete(LeadFileDraft $draft): void
    {
        self::disk()->delete(self::path($draft));
    }

    /**
     * `jpeg` and `jpg` are one type.
     *
     * @param  array<int, string>  $extensions
     * @return list<string>
     */
    public static function normaliseTypes(array $extensions): array
    {
        $types = array_map(static fn (string $type): string => $type === 'jpeg' ? 'jpg' : $type, $extensions);

        return array_values(array_intersect(self::TYPES, $types));
    }

    /** The largest single file PHP itself will take, in kilobytes. */
    public static function serverLimitKb(): int
    {
        return intdiv((int) UploadedFile::getMaxFilesize(), 1024);
    }

    /** `5120` as `5`, `1536` as `1.5`. */
    public static function megabytes(int $kilobytes): string
    {
        return (string) round($kilobytes / 1024, 1);
    }
}
