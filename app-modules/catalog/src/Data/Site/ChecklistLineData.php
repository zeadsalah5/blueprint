<?php

declare(strict_types=1);

namespace Finishing\Catalog\Data\Site;

use Spatie\LaravelData\Data;

/** One "what you receive" line, and the page of the service it describes when the editor picked one. */
class ChecklistLineData extends Data
{
    private const string SEPARATOR = ' — ';

    public function __construct(
        public string $text,
        public ?string $serviceSlug = null,
    ) {}

    /** The part before the dash: what a link wraps, so the link reads as the name of the work. */
    public function title(): string
    {
        return explode(self::SEPARATOR, $this->text, 2)[0];
    }

    public function rest(): string
    {
        return mb_substr($this->text, mb_strlen($this->title()));
    }
}
