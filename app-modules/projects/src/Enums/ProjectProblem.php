<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** Why an Action refused, in words that can be shown to a customer or to staff. */
enum ProjectProblem: string
{
    case AlreadyStarted = 'already_started';
    case NotAllowed = 'not_allowed';
    case NoTemplate = 'no_template';
    case NotApproved = 'not_approved';
    case AlreadyAnswered = 'already_answered';
    case NotYours = 'not_yours';
    case Empty = 'empty';

    public function message(): string
    {
        return (string) __('portal.problem.'.$this->value);
    }
}
