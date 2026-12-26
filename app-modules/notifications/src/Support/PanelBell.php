<?php

declare(strict_types=1);

namespace Finishing\Notifications\Support;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Finishing\Notifications\Contracts\StaffAlerts;

final class PanelBell implements StaffAlerts
{
    public function tell(iterable $people, string $title, ?string $body = null, ?string $url = null): void
    {
        foreach ($people as $person) {
            // Escaped: Filament shows both as HTML, and they carry what customers typed.
            $alert = Notification::make()->title(e($title))->body($body === null ? null : e($body));

            if ($url !== null) {
                $alert->actions([Action::make('open')->label('فتح')->url($url)->markAsRead()]);
            }

            if ($person->is_active) {
                $alert->sendToDatabase($person);
            }
        }
    }
}
