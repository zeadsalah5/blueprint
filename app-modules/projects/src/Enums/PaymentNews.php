<?php

declare(strict_types=1);

namespace Finishing\Projects\Enums;

/** What happened, for whoever has to be told. */
enum PaymentNews: string
{
    case Requested = 'payment.requested';
    case Received = 'payment.received';
    case ProofSent = 'payment.proof_sent';
    case ProofRejected = 'payment.proof_rejected';
}
