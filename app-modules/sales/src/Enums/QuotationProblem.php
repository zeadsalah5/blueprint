<?php

declare(strict_types=1);

namespace Finishing\Sales\Enums;

/** Why an action was refused, worded once for whoever has to read it. */
enum QuotationProblem: string
{
    case NotVisited = 'not_visited';
    case NoDraft = 'no_draft';
    case HasDraft = 'has_draft';
    case EmailMissing = 'email_missing';
    case Empty = 'empty';
    case Unpriced = 'unpriced';
    case NotPublished = 'not_published';
    case AlreadySigned = 'already_signed';
    case Answered = 'answered';
    case Superseded = 'superseded';
    case Expired = 'expired';
    case ReasonMissing = 'reason_missing';
    case UnknownChoice = 'unknown_choice';

    public function message(?string $locale = null): string
    {
        return (string) __('quotation.problem.'.$this->value, [], $locale);
    }
}
