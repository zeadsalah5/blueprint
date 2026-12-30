<?php

declare(strict_types=1);

namespace Finishing\Analytics\Enums;

/** Where one page view came from. */
enum VisitSource: string
{
    case Direct = 'direct';
    case Internal = 'internal';
    case Search = 'search';
    case Ads = 'ads';
    case Social = 'social';
    case Ai = 'ai';
    case AiCrawler = 'ai_crawler';
    case Site = 'site';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'مباشر',
            self::Internal => 'من جوه الموقع',
            self::Search => 'محرك بحث',
            self::Ads => 'إعلان Google',
            self::Social => 'سوشيال ميديا',
            self::Ai => 'أداة AI',
            self::AiCrawler => 'زاحف AI',
            self::Site => 'موقع تاني',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Direct, self::Internal => 'gray',
            self::Search => 'info',
            self::Ads => 'danger',
            self::Ai => 'success',
            self::Social, self::Site => 'primary',
            self::AiCrawler => 'warning',
        };
    }

    /** Whether it says how somebody reached the site, as opposed to moving around in it. */
    public function isChannel(): bool
    {
        return ! in_array($this, [self::Direct, self::Internal, self::AiCrawler], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $s): array => [$s->value, $s->label()], self::cases()), 1, 0);
    }
}
