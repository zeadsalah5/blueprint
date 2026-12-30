<?php

declare(strict_types=1);

namespace Finishing\Analytics\Enums;

enum ContactType: string
{
    case Phone = 'phone';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'اتصال',
            self::Whatsapp => 'واتساب',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Phone => 'success',
            self::Whatsapp => 'warning',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return [self::Phone->value => self::Phone->label(), self::Whatsapp->value => self::Whatsapp->label()];
    }
}
