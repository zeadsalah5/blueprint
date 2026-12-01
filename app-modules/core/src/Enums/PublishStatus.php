<?php

declare(strict_types=1);

namespace Finishing\Core\Enums;

/**
 * The publication state of any public record: a service, an area, a post, a
 * project. Shared from `core` so every module uses the same three words and
 * the SEO module can reason about "is this visible" without importing models.
 */
enum PublishStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Published => 'منشور',
            self::Archived => 'مؤرشف',
        };
    }

    /**
     * Filament badge colour. Archived is grey rather than red: it is a normal
     * end state, not an error.
     */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Published => 'success',
            self::Archived => 'gray',
        };
    }

    /**
     * Only published records are ever served to the public or put in a sitemap.
     */
    public function isPublic(): bool
    {
        return $this === self::Published;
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
