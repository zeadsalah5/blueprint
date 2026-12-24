<?php

declare(strict_types=1);

namespace Finishing\Projects\Data;

use Finishing\Projects\Enums\SubmissionKind;
use Illuminate\Http\UploadedFile;

final readonly class SubmissionData
{
    /**
     * @param  string  $id  Made on the phone, so a second try is recognised.
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $id,
        public SubmissionKind $kind,
        public int $userId,
        public array $data,
        public ?UploadedFile $file = null,
    ) {}
}
