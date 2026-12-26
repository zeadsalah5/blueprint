<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Models\NotificationTemplate;
use Illuminate\Support\Facades\DB;

/** Back to the original words. */
final class ResetTemplate implements Action
{
    public function handle(MessageKind $kind, string $locale): void
    {
        DB::transaction(static function () use ($kind, $locale): void {
            if (NotificationTemplate::query()->where('kind', $kind)->where('locale', $locale)->delete() > 0) {
                activity()->event('notifications.template_reset')->withProperties(['kind' => $kind->value, 'locale' => $locale])
                    ->log('رجوع لنص الرسالة الأصلي: '.$kind->label());
            }
        });
    }
}
