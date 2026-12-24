<?php

declare(strict_types=1);

namespace Finishing\Pricing\Settings;

use Spatie\LaravelSettings\Settings;

/** The cost auditor's rates. Written only by the UpdateAuditorRates action. */
class AuditorSettings extends Settings
{
    /**
     * Piasters and basis points by key. See AuditorRates.
     *
     * @var array<string, int>
     */
    public array $rates;

    /** Y-m-d, Cairo time. Shown on the page. */
    public string $last_updated;

    public static function group(): string
    {
        return 'cost_auditor';
    }
}
