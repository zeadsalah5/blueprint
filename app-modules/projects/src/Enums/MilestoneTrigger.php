<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** What makes a payment ready to be asked for. Asking is always a person's decision. */
enum MilestoneTrigger: string
{
    /** On signing, or on approval where it is extra work. */
    case AtOnce = 'at_once';
    case Phase = 'phase';
    /** Nobody has said yet, or somebody will decide on the day. */
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::AtOnce => 'على طول',
            self::Phase => 'بعد ما مرحلة تخلص',
            self::Manual => 'لما الحسابات تقرر',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
