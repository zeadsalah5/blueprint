<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Listeners;

use Finishing\Aftercare\Actions\PrepareWarranty;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Projects\Events\ProjectHandedOver;

final class PrepareWarrantyOnHandover
{
    public function __construct(private readonly PrepareWarranty $prepare) {}

    public function handle(ProjectHandedOver $event): void
    {
        try {
            $this->prepare->handle($event->projectId);
        } catch (AftercareRefused) {
            // No template yet. That must not stop a handover: the project's tab says what is missing.
        }
    }
}
