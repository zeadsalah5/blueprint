<?php

declare(strict_types=1);

namespace Finishing\Notifications\Channels;

use Finishing\Notifications\Contracts\WhatsAppSender;
use Illuminate\Notifications\Notification;

/**
 * Lets a Laravel notification list `whatsapp` beside `mail`.
 *
 * The notification supplies `toWhatsApp()`, returning the template name and
 * its parameters; this channel knows only how to hand that to whatever driver
 * is bound.
 */
final readonly class WhatsAppChannel
{
    public function __construct(private WhatsAppSender $sender) {}

    public function send(mixed $notifiable, Notification $notification): bool
    {
        if (! method_exists($notification, 'toWhatsApp')) {
            return false;
        }

        $to = $notifiable->routeNotificationFor('whatsapp', $notification);

        if (! is_string($to) || $to === '') {
            return false;
        }

        /** @var array{template: string, params: array<string, string>} $message */
        $message = $notification->toWhatsApp($notifiable);

        return $this->sender->send($to, $message['template'], $message['params']);
    }
}
