<?php

declare(strict_types=1);

namespace Finishing\Notifications\Tests;

use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Mail\CustomerMail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

final class Support
{
    /**
     * The emails queued to customers, of one kind or of all.
     *
     * @return Collection<int, CustomerMail>
     */
    public static function mails(?MessageKind $kind = null): Collection
    {
        return Mail::queued(CustomerMail::class)
            ->filter(static fn (CustomerMail $mail): bool => $kind === null || $mail->log->kind === $kind)->values();
    }

    /**
     * The ones that are about a project under way.
     *
     * @return Collection<int, CustomerMail>
     */
    public static function aboutProjects(): Collection
    {
        return self::mails()->filter(static fn (CustomerMail $mail): bool => $mail->log->kind->isAboutProject())->values();
    }

    /** The only one of its kind. */
    public static function mail(MessageKind $kind): CustomerMail
    {
        return self::mails($kind)->sole();
    }

    /** Test settings for a server that can really send. */
    public static function realMailer(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.test', 'mail.from.address' => 'office@example.test']);
    }
}
