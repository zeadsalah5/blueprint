<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

/** Where a request stands. The customer reads `aftercare.status.*` instead of label(). */
enum MaintenanceStatus: string
{
    case NeedsPrice = 'needs_price';
    case AwaitingCustomer = 'awaiting_customer';
    case Declined = 'declined';
    /** Covered, or paid for and agreed to. Only from here is a visit scheduled. */
    case Ready = 'ready';
    case Scheduled = 'scheduled';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::NeedsPrice => 'محتاج سعر',
            self::AwaitingCustomer => 'مستني موافقة العميل',
            self::Declined => 'العميل رفض السعر',
            self::Ready => 'محتاج ميعاد',
            self::Scheduled => 'الزيارة متحددة',
            self::Done => 'خلص',
            self::Cancelled => 'اتلغى',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NeedsPrice, self::Ready => 'danger',
            self::AwaitingCustomer => 'warning',
            self::Scheduled => 'info',
            self::Done => 'success',
            self::Declined, self::Cancelled => 'gray',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Done && $this !== self::Cancelled;
    }

    public function canBePriced(): bool
    {
        return in_array($this, [self::NeedsPrice, self::AwaitingCustomer, self::Declined], true);
    }

    /**
     * The next step is the office's.
     *
     * @return list<self>
     */
    public static function waitingForOffice(): array
    {
        return [self::NeedsPrice, self::Ready];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
