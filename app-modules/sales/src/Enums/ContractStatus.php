<?php

declare(strict_types=1);

namespace Finishing\Sales\Enums;

enum ContractStatus: string
{
    case AwaitingSignature = 'awaiting_signature';
    case Signed = 'signed';
    /** A newer version of the quotation was sent before this was signed. */
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingSignature => 'مستني التوقيع',
            self::Signed => 'اتوقّع',
            self::Void => 'ملغي',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AwaitingSignature => 'warning',
            self::Signed => 'success',
            self::Void => 'gray',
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
