<?php

declare(strict_types=1);

namespace Finishing\Crm\Enums;

/**
 * The seven steps of the quote wizard, in the board's order.
 *
 * An enum rather than an integer so the component cannot be off by one, and so
 * each step can own the fields it validates — `Next` checks the current step
 * and nothing else, which is what lets a visitor answer in peace instead of
 * being told about questions they have not reached.
 *
 * `Files` is skippable: uploads ship switched off, because this host cannot
 * scan a file (see `FileScanner`). When they are off the step is not rendered
 * and not counted, so the progress bar never shows a step nobody can reach.
 */
enum QuoteStep: int
{
    case Property = 1;
    case Services = 2;
    case Location = 3;
    case Details = 4;
    case Files = 5;
    case Contact = 6;
    case Review = 7;

    /** The short label on the progress bar. */
    public function label(): string
    {
        return (string) __('quote.step.'.$this->name);
    }

    /** The question at the top of the step. */
    public function question(): string
    {
        return (string) __('quote.q.'.$this->name);
    }

    /**
     * The fields this step is responsible for. `Next` validates these and
     * leaves the rest alone.
     *
     * @return list<string>
     */
    public function fields(): array
    {
        return match ($this) {
            self::Property => ['propertyType', 'propertyTypeNote'],
            self::Services => ['serviceSlugs', 'serviceOther'],
            self::Location => ['areaSlug', 'areaNotListed', 'areaNote'],
            self::Details => ['sizeSqm', 'finishingLevelId', 'budgetBand', 'startWindow', 'notes'],
            self::Files => [],
            self::Contact => ['name', 'phone', 'whatsappSame', 'whatsapp', 'email', 'preferredContact'],
            self::Review => ['consent'],
        };
    }

    public function isFirst(): bool
    {
        return $this === self::Property;
    }

    public function isLast(): bool
    {
        return $this === self::Review;
    }

    /**
     * The steps actually shown, which is all of them unless uploads are off.
     *
     * @return list<self>
     */
    public static function enabled(bool $uploads): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $step): bool => $uploads || $step !== self::Files,
        ));
    }
}
