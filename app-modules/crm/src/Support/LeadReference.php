<?php

declare(strict_types=1);

namespace Finishing\Crm\Support;

use Finishing\Crm\Models\Lead;

/**
 * The reference a customer is given to quote back at us.
 *
 * `L-26-00147`: the year, then a counter within that year. Short enough to
 * read down a phone line, which is the only requirement that matters — a ULID
 * is unambiguous and unsayable.
 *
 * It is **not** the primary key and is generated after the row exists, so a
 * rolled-back submission never burns a number a customer was told. The small
 * cost is that references have gaps when a lead is deleted, which is correct:
 * the gap is the deletion.
 *
 * Soft-deleted leads are counted when picking the next number. Reusing the
 * reference of a deleted lead would let two different enquiries answer to the
 * same number, and support calls would then be ambiguous for ever.
 */
final class LeadReference
{
    public static function next(?int $year = null): string
    {
        $year ??= (int) now('Africa/Cairo')->format('Y');
        $suffix = substr((string) $year, -2);

        $used = Lead::withTrashed()
            ->where('reference', 'like', 'L-'.$suffix.'-%')
            ->count();

        return self::format($year, $used + 1);
    }

    public static function format(int $year, int $sequence): string
    {
        return sprintf('L-%s-%05d', substr((string) $year, -2), $sequence);
    }
}
