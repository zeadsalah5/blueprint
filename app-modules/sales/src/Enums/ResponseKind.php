<?php

declare(strict_types=1);

namespace Finishing\Sales\Enums;

enum ResponseKind: string
{
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case ChangesRequested = 'changes_requested';

    public function status(): QuotationStatus
    {
        return QuotationStatus::from($this->value);
    }

    public function needsMessage(): bool
    {
        return $this !== self::Accepted;
    }
}
