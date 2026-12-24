<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** Where a request for material stands. */
enum MaterialStatus: string
{
    case Requested = 'requested';
    case Ordered = 'ordered';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'مطلوبة',
            self::Ordered => 'اتطلبت من المورد',
            self::Delivered => 'وصلت الموقع',
            self::Cancelled => 'اتلغت',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::Ordered => 'info',
            self::Delivered => 'success',
            self::Cancelled => 'gray',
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
