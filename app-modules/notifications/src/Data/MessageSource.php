<?php

declare(strict_types=1);

namespace Finishing\Notifications\Data;

final readonly class MessageSource
{
    /**
     * @param  list<string>  $body  Language keys, one a paragraph. Anything else is used as it is.
     * @param  list<string>  $note  The same, under the button.
     */
    public function __construct(
        public string $subject,
        public array $body,
        public array $note = [],
        public ?string $button = null,
    ) {}
}
