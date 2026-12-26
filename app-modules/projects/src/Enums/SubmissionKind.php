<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** What a supervisor's phone sends. */
enum SubmissionKind: string
{
    case CheckIn = 'check_in';
    case Report = 'report';
    case Photo = 'photo';
    case Issue = 'issue';
    case Material = 'material';
    // Recorded by the aftercare module.
    case Visit = 'visit';
    case VisitPhoto = 'visit_photo';
}
