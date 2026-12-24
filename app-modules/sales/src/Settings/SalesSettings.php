<?php

declare(strict_types=1);

namespace Finishing\Sales\Settings;

use Spatie\LaravelSettings\Settings;

class SalesSettings extends Settings
{
    /** How long a quotation can be accepted after it is sent. */
    public int $validity_days;

    /** Basis points. Zero shows no tax line. A sent version keeps the rate it was sent with. */
    public int $tax_rate;

    /** Plain text with the variables of `ContractText`. Arabic, the language it is binding in. */
    public string $contract_body;

    /**
     * Name, and percent in basis points; 10,000 in all.
     *
     * `@phpstan-var` and not `@var`, which the settings package would parse (see HomepageSettings).
     *
     * @phpstan-var array<int, array{name: string, percent: int}>
     */
    public array $milestones;

    public static function group(): string
    {
        return 'sales';
    }

    public function hasContract(): bool
    {
        return trim($this->contract_body) !== ''
            && array_sum(array_column($this->milestones, 'percent')) === 10_000;
    }
}
