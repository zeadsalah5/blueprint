<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Notifications\Enums\MessageStatus;
use Finishing\Notifications\Models\MessageLog;
use Illuminate\Support\Str;

/** Writes down whether an email left. */
final class RecordDelivery implements Action
{
    public const string NO_MAILER = 'مفيش إيميل إرسال حقيقي متظبط على السيرفر.';

    public function handle(MessageLog $log, ?string $error): void
    {
        $log->update($error === null
            ? ['status' => MessageStatus::Sent, 'error' => null, 'sent_at' => now()]
            : ['status' => MessageStatus::Failed, 'error' => Str::limit($error, 290, '…'), 'sent_at' => null]);
    }
}
