<?php

declare(strict_types=1);

namespace Finishing\Sales\Jobs;

use Finishing\Sales\Actions\ArchiveContract;
use Finishing\Sales\Models\Contract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ArchiveSignedContract implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $contractId) {}

    public function handle(ArchiveContract $archive): void
    {
        $archive->handle(Contract::query()->findOrFail($this->contractId));
    }
}
