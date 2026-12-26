<?php

declare(strict_types=1);

namespace Finishing\Notifications\Support;

use Finishing\Notifications\Data\MessageText;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Mail\CustomerMail;
use Finishing\Notifications\Models\MessageLog;

/** The real email, with examples in place of a customer. Nothing is saved or sent. */
final class MessagePreview
{
    public static function html(MessageKind $kind, string $locale, MessageText $text): string
    {
        $filled = $text->fill(array_map(static fn (array $word): string => $word[1], $kind->words()));
        $button = app(TemplateBook::class)->button($kind, $locale);

        return self::of(new MessageLog(['kind' => $kind, 'locale' => $locale, 'subject' => $filled->subject, 'payload' => [
            'body' => $filled->body, 'note' => $filled->note,
            'url' => $button === null ? null : url('/'), 'button' => $button,
            'stop' => $kind->topic() === null ? null : url('/'),
            'paper' => null, 'paper_id' => null,
        ]]));
    }

    public static function of(MessageLog $log): string
    {
        return (new CustomerMail($log))->locale($log->locale)->render();
    }
}
