<?php

declare(strict_types=1);

namespace Finishing\Notifications\Contracts;

/**
 * Sends a templated WhatsApp message.
 *
 * A contract now and a driver in phase 13 (ADR 24): the Business API needs an
 * approved template per message and a verified number, neither of which this
 * company has yet. Writing the seam now means the visit confirmation already
 * asks for WhatsApp and simply has nowhere to send it — rather than the whole
 * notification being rewritten later.
 *
 * Templated, not free text, because that is the only thing the Business API
 * will deliver to someone who has not messaged the business first.
 */
interface WhatsAppSender
{
    /**
     * @param  string  $to  An E.164 number.
     * @param  string  $template  The approved template's name.
     * @param  array<string, string>  $params  Its placeholder values.
     * @return bool Whether it was handed to the provider.
     */
    public function send(string $to, string $template, array $params): bool;

    /** Whether a provider is configured at all. */
    public function isAvailable(): bool;
}
