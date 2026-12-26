<?php

declare(strict_types=1);

namespace Finishing\Notifications\Data;

/** A message's words: either with its {placeholders}, or with them filled in. */
final readonly class MessageText
{
    public function __construct(
        public string $subject,
        public string $body,
        public ?string $note = null,
    ) {}

    /** @param array<string, string> $words */
    public function fill(array $words): self
    {
        $map = [];

        foreach ($words as $name => $value) {
            $map['{'.$name.'}'] = $value;
        }

        // strtr() never looks inside what it has just put in, so a customer
        // called "{reference}" stays exactly that.
        return new self(
            // A line break in a subject would start a new mail header.
            trim((string) preg_replace('/\s+/u', ' ', strtr($this->subject, $map))),
            strtr($this->body, $map),
            $this->note === null ? null : strtr($this->note, $map),
        );
    }

    /** @return list<string> */
    public function placeholders(): array
    {
        preg_match_all('/\{([^{}]*)\}/u', $this->subject."\n".$this->body."\n".$this->note, $found);

        return array_values(array_unique($found[1]));
    }
}
