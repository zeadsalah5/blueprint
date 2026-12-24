<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Support;

use Closure;
use Filament\Notifications\Notification;
use Finishing\Projects\Exceptions\ProjectRefused;

/** Runs an Action from a screen, and says why when it refuses. */
final class Refusal
{
    /**
     * @param  Closure(): mixed  $work
     */
    public static function guard(Closure $work, string $done): void
    {
        try {
            $work();
            Notification::make()->success()->title($done)->send();
        } catch (ProjectRefused $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
        }
    }
}
