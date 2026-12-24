<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Pricing\Settings\AuditorSettings;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Spatie\LaravelSettings\Exceptions\MissingSettings;

/** The rates in force: the panel's, or the shipped file when those are unusable. */
final class AuditorRateBook
{
    public function current(): AuditorRates
    {
        try {
            $settings = app(AuditorSettings::class);

            return AuditorRates::fromStored($settings->rates, $settings->last_updated);
        } catch (MissingSettings|InvalidArgumentException $e) {
            Log::warning('Cost auditor is using pricing_config.json: '.$e->getMessage());

            return AuditorRates::fromFile();
        }
    }
}
