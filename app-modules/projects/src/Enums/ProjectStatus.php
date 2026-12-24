<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** Where a project stands. The customer reads `portal.status.*` instead of label(). */
enum ProjectStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'لسه ما بدأش',
            self::Active => 'شغال',
            self::OnHold => 'واقف مؤقتًا',
            self::Completed => 'اتسلّم',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'gray',
            self::Active => 'info',
            self::OnHold => 'warning',
            self::Completed => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }

    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Planned => false, // StartProject does this, with a team and phases.
            self::Active => $next === self::OnHold || $next === self::Completed,
            self::OnHold, self::Completed => $next === self::Active,
        };
    }
}
