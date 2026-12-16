<?php

declare(strict_types=1);

namespace Finishing\Core\Data;

use Spatie\LaravelData\Data;

/**
 * One question and answer. The seo module turns a list of these into FAQPage
 * JSON-LD from phase 04, which is why the answer is kept as its own string
 * rather than folded into rendered HTML.
 */
class FaqData extends Data
{
    public function __construct(
        public string $question,
        public string $answer,
    ) {}
}
