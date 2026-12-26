<?php

declare(strict_types=1);

namespace Finishing\Notifications\Data;

use Finishing\Notifications\Contracts\MessagePaper;
use Finishing\Notifications\Enums\MessageKind;

final readonly class OutgoingMessage
{
    /**
     * @param  array<string, string>  $words
     * @param  class-string<MessagePaper>|null  $paper  What makes the attachment, and of which record.
     */
    public function __construct(
        public MessageKind $kind,
        public ?string $email,
        public array $words,
        public ?int $customerId = null,
        public ?string $url = null,
        public string $locale = 'ar',
        public ?string $paper = null,
        public ?int $paperId = null,
    ) {}
}
