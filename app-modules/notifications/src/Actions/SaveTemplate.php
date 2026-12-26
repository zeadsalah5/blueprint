<?php

declare(strict_types=1);

namespace Finishing\Notifications\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Notifications\Data\MessageText;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Exceptions\TemplateRefused;
use Finishing\Notifications\Models\NotificationTemplate;
use Finishing\Notifications\Support\TemplateBook;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Changes what customers are sent from now on. Emails already written keep their words. */
final class SaveTemplate implements Action
{
    public function __construct(private readonly TemplateBook $templates) {}

    public function handle(MessageKind $kind, string $locale, MessageText $text): void
    {
        $used = $text->placeholders();
        $unknown = array_diff($used, array_keys($kind->words()));
        $missing = array_diff($this->templates->required($kind), $used);

        if ($unknown !== []) {
            throw TemplateRefused::unknown(array_values($unknown));
        }

        if ($missing !== []) {
            throw TemplateRefused::missing(array_values($missing));
        }

        // What is left once the good ones are out: "{name" or "name}".
        if (preg_match('/[{}]/', (string) preg_replace('/\{[^{}]*\}/u', '', $text->subject.$text->body.$text->note)) === 1) {
            throw TemplateRefused::broken();
        }

        DB::transaction(static function () use ($kind, $locale, $text): void {
            $template = NotificationTemplate::query()->updateOrCreate(['kind' => $kind, 'locale' => $locale], [
                'subject' => $text->subject, 'body' => $text->body, 'note' => $text->note, 'updated_by' => Auth::guard('web')->id(),
            ]);

            activity()->performedOn($template)->event('notifications.template_saved')
                ->withProperties(['kind' => $kind->value, 'locale' => $locale, 'subject' => $text->subject, 'body' => $text->body, 'note' => $text->note])
                ->log('تعديل قالب رسالة: '.$kind->label());
        });
    }
}
