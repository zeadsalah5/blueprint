<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Filament\Support;

use Closure;
use Filament\Notifications\Notification;
use Finishing\Aftercare\Exceptions\AftercareRefused;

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
        } catch (AftercareRefused $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
        }
    }
}
