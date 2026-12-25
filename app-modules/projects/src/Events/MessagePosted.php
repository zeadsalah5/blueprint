<?php

declare(strict_types=1);

namespace Finishing\Projects\Events;

use Finishing\Core\Events\DomainEvent;

/** Dispatched inside the transaction, so a listener that sends anything must wait for the commit. */
final class MessagePosted extends DomainEvent
{
    /**
     * @param  bool  $isFirstUnread  False while an earlier message from the same side still waits to be read.
     */
    public function __construct(public readonly int $messageId, public readonly string $messageUlid, public readonly bool $isFirstUnread)
    {
        parent::__construct();
    }

    public function name(): string
    {
        return 'message.posted';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['message' => $this->messageUlid];
    }
}
