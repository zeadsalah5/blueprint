<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Support;

use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenancePhoto;
use Finishing\Core\Support\PrivatePictures;
use Illuminate\Support\Str;

/** Pictures of a problem and of its repair, taken inside somebody's home. */
final class MaintenanceFiles
{
    public const array SIZES = [400, 1600];

    public function __construct(private readonly PrivatePictures $pictures) {}

    /**
     * Keeps all of them or none.
     *
     * @param  list<string>  $sources
     * @return list<string> The ulid each photo's row must have.
     */
    public function store(string $requestUlid, array $sources): array
    {
        $kept = [];

        foreach ($sources as $source) {
            $ulid = (string) Str::ulid();
            $copies = [];

            foreach (self::SIZES as $size) {
                $copies[self::path($requestUlid, $ulid, $size)] = $size;
            }

            if (! $this->pictures->store($source, $copies)) {
                $this->delete($requestUlid, $kept);

                throw new AftercareRefused(AftercareProblem::Unreadable);
            }

            $kept[] = $ulid;
        }

        return $kept;
    }

    public function read(MaintenancePhoto $photo, int $size): ?string
    {
        return $this->pictures->read(self::path($photo->request->ulid, $photo->ulid, $size));
    }

    /**
     * @param  list<string>  $ulids
     */
    public function delete(string $requestUlid, array $ulids): void
    {
        foreach ($ulids as $ulid) {
            $this->pictures->delete(array_map(static fn (int $size): string => self::path($requestUlid, $ulid, $size), self::SIZES));
        }
    }

    private static function path(string $requestUlid, string $photoUlid, int $size): string
    {
        return "maintenance/{$requestUlid}/{$photoUlid}-{$size}.webp";
    }
}
