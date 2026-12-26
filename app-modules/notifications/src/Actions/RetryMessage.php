<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Notifications\Enums\MessageStatus;
use Finishing\Notifications\Mail\CustomerMail;
use Finishing\Notifications\Models\MessageLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Sends a failed email again, in the same words. */
final class RetryMessage implements Action
{
    /** @return bool False when it is not failed any more: two people pressed the button. */
    public function handle(MessageLog $log): bool
    {
        return DB::transaction(static function () use ($log): bool {
            $claimed = MessageLog::query()->whereKey($log->id)->where('status', MessageStatus::Failed)
                ->update(['status' => MessageStatus::Waiting, 'error' => null]);

            if ($claimed === 0) {
                return false;
            }

            activity()->performedOn($log)->event('notifications.retried')->log('إعادة إرسال رسالة لعميل');
            Mail::to($log->email)->locale($log->locale)->queue((new CustomerMail($log->refresh()))->afterCommit());

            return true;
        });
    }
}
