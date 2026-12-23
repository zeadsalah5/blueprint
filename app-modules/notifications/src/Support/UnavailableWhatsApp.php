<?php

declare(strict_types=1);

namespace Finishing\Notifications\Support;

use Finishing\Notifications\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Log;

/**
 * The WhatsApp driver until phase 13: it sends nothing and says so.
 *
 * It returns false rather than true, and logs at warning rather than info,
 * because a notification that silently evaporates is the failure mode that
 * costs a company a customer. Code that needs to know whether the person was
 * actually reached asks `isAvailable()` first and can then tell a human to
 * pick up the phone.
 */
final class UnavailableWhatsApp implements WhatsAppSender
{
    /**
     * @param  array<string, string>  $params
     */
    public function send(string $to, string $template, array $params): bool
    {
        Log::warning('A WhatsApp message was requested with no provider configured.', [
            'template' => $template,
            // The number is deliberately not logged: it is a customer's
            // personal data and the log is not the place for it.
            'params' => array_keys($params),
        ]);

        return false;
    }

    public function isAvailable(): bool
    {
        return false;
    }
}
