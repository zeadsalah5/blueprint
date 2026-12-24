<?php

declare(strict_types=1);

namespace Finishing\Pricing\Data;

use Finishing\Pricing\Enums\QuoteRisk;
use Spatie\LaravelData\Data;

class QuoteRiskResult extends Data
{
    public function __construct(
        public QuoteRisk $level,
        /** How far below or above our total, in whole percent. Zero when fair. */
        public int $percent,
    ) {}

    public function message(?string $locale = null): string
    {
        return (string) __('auditor.riskMsg.'.$this->level->value, ['percent' => $this->percent], $locale);
    }
}
