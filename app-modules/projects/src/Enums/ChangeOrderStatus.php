<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** Where extra work stands. The customer reads `portal.order.*` instead of label(). */
enum ChangeOrderStatus: string
{
    case Proposed = 'proposed';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Executed = 'executed';

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'مستني العميل',
            self::Approved => 'العميل وافق',
            self::Rejected => 'العميل رفض',
            self::Withdrawn => 'اتسحب',
            self::Executed => 'اتنفذ',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Proposed => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Withdrawn => 'gray',
            self::Executed => 'info',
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
