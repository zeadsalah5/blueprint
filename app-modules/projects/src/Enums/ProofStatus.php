<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

enum ProofStatus: string
{
    case Waiting = 'waiting';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
