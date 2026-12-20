<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Enums;

/**
 * The three tabs of a case study's gallery.
 *
 * "Before" is the one most companies skip and the one that proves the most:
 * a finished room says little without the bare concrete it started as.
 */
enum ProjectStage: string
{
    case Before = 'before';
    case During = 'during';
    case After = 'after';

    /** Admin wording, Arabic only (ADR 40). */
    public function label(): string
    {
        return match ($this) {
            self::Before => 'قبل',
            self::During => 'أثناء التنفيذ',
            self::After => 'بعد',
        };
    }

    /** Public wording, from lang/*.json because the site has two languages. */
    public function labelKey(): string
    {
        return 'project.stage.'.$this->value;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
