<?php

declare(strict_types=1);

namespace Finishing\Content\Enums;

/** The fixed pages. The value is the route name and the last part of the address. */
enum PageKey: string
{
    case About = 'about';
    case Privacy = 'privacy';
    case Terms = 'terms';

    public function label(): string
    {
        return match ($this) {
            self::About => 'من نحن',
            self::Privacy => 'سياسة الخصوصية',
            self::Terms => 'الشروط والأحكام',
        };
    }

    /** Legal text is read, not browsed: no call to action under it. */
    public function isLegal(): bool
    {
        return $this !== self::About;
    }
}
