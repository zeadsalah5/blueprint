<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

/** Why an Action refused, in words that can be shown to a customer or to staff. */
enum AftercareProblem: string
{
    case NotHandedOver = 'not_handed_over';
    case NoTemplate = 'no_template';
    case NoItems = 'no_items';
    case NotAllowed = 'not_allowed';
    case NotYours = 'not_yours';
    case ItemGone = 'item_gone';
    case Unreadable = 'unreadable';
    case PriceChanged = 'price_changed';
    case NotApproved = 'not_approved';
    case VisitOpen = 'visit_open';
    case VisitClosed = 'visit_closed';
    case BadTime = 'bad_time';
    case NotASupervisor = 'not_a_supervisor';
    case NoReviewLink = 'no_review_link';

    public function message(): string
    {
        return (string) __('aftercare.problem.'.$this->value);
    }
}
