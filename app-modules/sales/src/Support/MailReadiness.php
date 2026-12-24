<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

/** Whether an email written now would leave the building. The signing code depends on it. */
final class MailReadiness
{
    public function isReady(): bool
    {
        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport");
        $from = (string) config('mail.from.address');

        return ! in_array($transport, [null, 'log', 'array'], true)
            && filter_var($from, FILTER_VALIDATE_EMAIL) !== false
            && ! str_ends_with($from, '@example.com');
    }
}
