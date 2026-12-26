<?php

declare(strict_types=1);

namespace Finishing\Notifications\Enums;

enum MessageStatus: string
{
    case Waiting = 'waiting';

    /** The mail server took it. Whether anybody read it is not something we know. */
    case Sent = 'sent';

    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'مستنية',
            self::Sent => 'اتبعتت',
            self::Failed => 'فشلت',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'gray',
            self::Sent => 'success',
            self::Failed => 'danger',
        };
    }
}
