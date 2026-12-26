<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use finfo;
use Finishing\Core\Contracts\FileScanner;
use Finishing\Core\Support\ImageMemory;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PaymentProof;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image;
use Throwable;

/** Pictures of bank transfers: on the private disk, with no public address, and drawn again from their pixels. */
final class ProofFiles
{
    private const int EDGE = 1600;

    public function __construct(private readonly FileScanner $scanner) {}

    public function store(string $projectUlid, string $proofUlid, string $source): void
    {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($source);
        $size = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? @getimagesize($source) : false;

        if ($size === false || ! ImageMemory::canHold($size[0], $size[1], self::EDGE) || ! $this->scanner->scan($source)->isSafeToKeep()) {
            throw new ProjectRefused(ProjectProblem::Unreadable);
        }

        self::disk()->makeDirectory("payment-proofs/{$projectUlid}");

        try {
            Image::useImageDriver(ImageDriver::Gd)->loadFile($source)
                ->fit(Fit::Max, self::EDGE, self::EDGE)->format('webp')->quality(80)
                ->save(Storage::disk('local')->path(self::path($projectUlid, $proofUlid)));
        } catch (Throwable $failure) {
            report($failure);
            $this->delete($projectUlid, $proofUlid);

            throw new ProjectRefused(ProjectProblem::Unreadable);
        }
    }

    public function read(PaymentProof $proof): ?string
    {
        return self::disk()->get(self::path($proof->project->ulid, $proof->ulid));
    }

    public function delete(string $projectUlid, string $proofUlid): void
    {
        self::disk()->delete(self::path($projectUlid, $proofUlid));
    }

    private static function path(string $projectUlid, string $proofUlid): string
    {
        return "payment-proofs/{$projectUlid}/{$proofUlid}.webp";
    }

    private static function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
