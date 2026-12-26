<?php

declare(strict_types=1);

namespace Finishing\Notifications\Contracts;

use Illuminate\Mail\Mailables\Attachment;

/** A PDF that goes with a message. Made as the message leaves, not kept in the queue. */
interface MessagePaper
{
    public function attachment(int $id): Attachment;
}
