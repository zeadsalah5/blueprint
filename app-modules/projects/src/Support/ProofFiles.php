<?php

declare(strict_types=1);

namespace Finishing\Projects\Support;

use Finishing\Core\Support\PrivatePictures;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PaymentProof;

/** Pictures of bank transfers. */
final class ProofFiles
{
    private const int EDGE = 1600;

    public function __construct(private readonly PrivatePictures $pictures) {}

    public function store(string $projectUlid, string $proofUlid, string $source): void
    {
        if (! $this->pictures->store($source, [self::path($projectUlid, $proofUlid) => self::EDGE])) {
            throw new ProjectRefused(ProjectProblem::Unreadable);
        }
    }

    public function read(PaymentProof $proof): ?string
    {
        return $this->pictures->read(self::path($proof->project->ulid, $proof->ulid));
    }

    public function delete(string $projectUlid, string $proofUlid): void
    {
        $this->pictures->delete([self::path($projectUlid, $proofUlid)]);
    }

    private static function path(string $projectUlid, string $proofUlid): string
    {
        return "payment-proofs/{$projectUlid}/{$proofUlid}.webp";
    }
}
