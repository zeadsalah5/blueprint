<?php

declare(strict_types=1);

namespace Finishing\Identity\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Contracts\CustomerCodeSender;
use Finishing\Identity\Exceptions\PanelCannotOpen;
use Laravel\Pennant\Feature;

/** Opens the client portal or the field app, or closes it again. */
final class SwitchPanel implements Action
{
    public function __construct(private readonly CustomerCodeSender $codes) {}

    public function handle(PanelFeature $panel, bool $open): void
    {
        if ($open === $panel->isOpen()) {
            return;
        }

        // Open with nothing to send a code with, it is a door nobody has a key to.
        if ($open && $panel === PanelFeature::ClientPortal && ! $this->codes->isAvailable()) {
            throw new PanelCannotOpen('No mailer that really sends.');
        }

        $open ? Feature::for(null)->activate($panel->value) : Feature::for(null)->deactivate($panel->value);

        activity()->event('panel.switched')->withProperties(['panel' => $panel->value, 'open' => $open])
            ->log($open ? 'فتح لوحة' : 'قفل لوحة');
    }
}
