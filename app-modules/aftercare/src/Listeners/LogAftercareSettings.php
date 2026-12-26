<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Listeners;

use Finishing\Aftercare\Settings\AftercareSettings;
use Spatie\LaravelSettings\Events\SavingSettings;

final class LogAftercareSettings
{
    public function handle(SavingSettings $event): void
    {
        if (! $event->settings instanceof AftercareSettings || $event->originalValues === null) {
            return;
        }

        $changed = $event->properties->filter(static fn (mixed $value, string $key): bool => $event->originalValues->get($key) !== $value)->keys()->all();

        if ($changed !== []) {
            activity()->event('aftercare.settings_changed')->withProperties(['changed' => $changed])->log('تعديل إعدادات ما بعد التسليم');
        }
    }
}
