<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** The customer reads `portal.pay.method.*` instead of label(). */
enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Instapay = 'instapay';
    case Cash = 'cash';
    case Cheque = 'cheque';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'تحويل بنكي',
            self::Instapay => 'InstaPay',
            self::Cash => 'كاش',
            self::Cheque => 'شيك',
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
