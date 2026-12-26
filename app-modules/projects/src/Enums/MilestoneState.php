<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** Where one payment stands, worked out from its rows and never stored. */
enum MilestoneState: string
{
    case Waiting = 'waiting';
    case Ready = 'ready';
    case Requested = 'requested';
    case Overdue = 'overdue';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'لسه معادها ماجاش',
            self::Ready => 'جاهزة للإصدار',
            self::Requested => 'مطلوبة من العميل',
            self::Overdue => 'متأخرة',
            self::Paid => 'مدفوعة',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'gray',
            self::Ready => 'info',
            self::Requested => 'warning',
            self::Overdue => 'danger',
            self::Paid => 'success',
        };
    }
}
