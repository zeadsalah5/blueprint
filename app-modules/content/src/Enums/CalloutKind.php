<?php

declare(strict_types=1);

namespace Finishing\Content\Enums;

/**
 * What a callout is for. Four, because the board draws four.
 */
enum CalloutKind: string
{
    case Info = 'info';
    case Tip = 'tip';
    case Warning = 'warning';
    case Note = 'note';

    /** The Lucide icon the board pairs with each. */
    public function icon(): string
    {
        return match ($this) {
            self::Info => 'info',
            self::Tip => 'zap',
            self::Warning => 'alert',
            self::Note => 'note',
        };
    }

    /** Public wording lives in lang/*.json, because the article has two languages (ADR 40). */
    public function labelKey(): string
    {
        return 'article.callout.'.$this->value;
    }

    /** The admin is Arabic only and keeps its own wording (ADR 40). */
    public function label(): string
    {
        return match ($this) {
            self::Info => 'معلومة',
            self::Tip => 'نصيحة',
            self::Warning => 'تحذير',
            self::Note => 'ملاحظة',
        };
    }
}
