<?php

declare(strict_types=1);

namespace Finishing\Projects\Listeners;

use Finishing\Projects\Settings\PaymentSettings;
use Spatie\LaravelSettings\Events\SavingSettings;

/** Writes down who changed where customers send their money: which lines, and not what they say. */
final class LogPaymentSettings
{
    public function handle(SavingSettings $event): void
    {
        if (! $event->settings instanceof PaymentSettings || $event->originalValues === null) {
            return;
        }

        $changed = $event->properties->filter(static fn (mixed $value, string $key): bool => $event->originalValues->get($key) !== $value)->keys()->all();

        if ($changed !== []) {
            activity()->event('payments.settings_changed')->withProperties(['changed' => $changed])->log('تعديل إعدادات الدفعات');
        }
    }
}
