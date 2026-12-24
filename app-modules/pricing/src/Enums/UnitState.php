<?php

declare(strict_types=1);

namespace Finishing\Pricing\Enums;

/** The condition the flat is handed over in. */
enum UnitState: string
{
    case RedBrick = 'red_brick';
    case SemiFinished = 'semi_finished';
    case Renovation = 'renovation';

    public function label(?string $locale = null): string
    {
        return (string) __('auditor.state.'.$this->value, locale: $locale);
    }
}
