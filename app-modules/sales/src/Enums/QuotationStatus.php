<?php

declare(strict_types=1);

namespace Finishing\Sales\Enums;

enum QuotationStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case ChangesRequested = 'changes_requested';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Sent => 'اتبعت',
            self::ChangesRequested => 'طلب تعديل',
            self::Accepted => 'موافقة',
            self::Rejected => 'مرفوض',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Sent => 'info',
            self::ChangesRequested => 'warning',
            self::Accepted => 'success',
            self::Rejected => 'danger',
        };
    }

    /** Asking for a change does not take the offer away: the customer may still accept it as it is. */
    public function canBeAnswered(): bool
    {
        return $this === self::Sent || $this === self::ChangesRequested;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
