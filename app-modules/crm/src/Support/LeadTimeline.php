<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Identity\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

/** Turns one activity-log entry about a lead into a sentence staff can read. */
final class LeadTimeline
{
    public static function describe(Activity $activity): string
    {
        $data = collect($activity->properties);

        return match (true) {
            $activity->event === 'lead.received' => 'وصل الطلب من '.(LeadSource::tryFrom((string) $data->get('source'))?->label() ?? 'الموقع'),
            $activity->event === 'lead.status_changed' => self::statusChange($data->get('from'), $data->get('to'), $data->get('reason')),
            $activity->description === 'site visit booked' => 'اتحجزت معاينة: '.self::when((string) $data->get('starts_at')),
            $activity->description === 'site visit cancelled' => 'اتلغت المعاينة',
            $activity->description === 'attachment failed' => 'ملف لم يُحفظ: '.$data->get('name').' — اطلبه من العميل مرة أخرى',
            $activity->event === 'updated' => self::changes($activity),
            default => (string) $activity->description,
        };
    }

    private static function changes(Activity $activity): string
    {
        /** @var array<string, mixed> $new */
        $new = (array) data_get($activity->getAttribute('attribute_changes'), 'attributes', []);
        /** @var array<string, mixed> $old */
        $old = (array) data_get($activity->getAttribute('attribute_changes'), 'old', []);
        $lines = [];

        if (array_key_exists('assigned_to', $new)) {
            $lines[] = 'المسؤول: '.self::staff($old['assigned_to'] ?? null).' ← '.self::staff($new['assigned_to']);
        }

        if (array_key_exists('status', $new)) {
            $lines[] = self::statusChange($old['status'] ?? null, $new['status'], null);
        }

        return $lines === [] ? 'تعديل بيانات الطلب' : implode('، ', $lines);
    }

    private static function statusChange(mixed $from, mixed $to, mixed $reason): string
    {
        $label = static fn (mixed $value): string => LeadStatus::tryFrom((string) $value)?->label() ?? '—';
        $text = 'الحالة: '.$label($from).' ← '.$label($to);

        return blank($reason) ? $text : $text.' (السبب: '.$reason.')';
    }

    private static function staff(mixed $id): string
    {
        return $id === null
            ? 'لا أحد'
            : (string) (User::withTrashed()->whereKey($id)->value('name') ?? 'مستخدم محذوف');
    }

    private static function when(string $iso): string
    {
        return $iso === '' ? '—' : Carbon::parse($iso)->timezone('Africa/Cairo')->translatedFormat('l j F — g:i a');
    }
}
