<?php

declare(strict_types=1);

namespace Finishing\Identity\Notifications;

use Finishing\Core\Settings\CompanySettings;
use Finishing\Identity\Actions\SendCustomerLoginCode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * Sent as soon as the page has answered, not through the database queue: the
 * cron would keep the customer waiting up to a minute, and the code would sit
 * readable in the jobs table. Sending it before answering would take longer
 * for a number we know, which tells a stranger that we know it.
 */
final class CustomerLoginCodeMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(#[SensitiveParameter] private readonly string $code)
    {
        $this->onConnection('deferred');
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = app(CompanySettings::class)->name[app()->getLocale()] ?? null;

        return (new MailMessage)
            ->subject((string) __('portal.mail.subject', ['company' => filled($name) ? $name : config('app.name')]))
            ->markdown('mail.customer-login-code', ['code' => $this->code, 'minutes' => SendCustomerLoginCode::MINUTES]);
    }
}
