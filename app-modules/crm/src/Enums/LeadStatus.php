<?php

declare(strict_types=1);

namespace Finishing\Crm\Enums;

/**
 * Where a lead stands in the pipeline.
 *
 * The order of the cases is the order of the kanban columns, so the board
 * reads left to right as the work actually progresses. Two of them are end
 * states: `Won` and `Lost`.
 *
 * `Lost` is the only status that requires a reason, which is why
 * `requiresReason()` exists rather than the panel hard-coding the check. A
 * pipeline that cannot say why it loses work teaches the company nothing.
 */
enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case VisitBooked = 'visit_booked';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Contacted => 'تم التواصل',
            self::Qualified => 'مؤهَّل',
            self::VisitBooked => 'معاينة محجوزة',
            self::Quoted => 'تم إرسال العرض',
            self::Won => 'تم التعاقد',
            self::Lost => 'خسارة',
        };
    }

    /**
     * Filament badge colour. `Lost` is grey rather than red: losing a lead is
     * a normal outcome that the company needs to record honestly, not an
     * error to be alarmed by. Red is kept for things that are actually wrong.
     */
    public function color(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted, self::Qualified => 'warning',
            self::VisitBooked, self::Quoted => 'primary',
            self::Won => 'success',
            self::Lost => 'gray',
        };
    }

    /** Whether the pipeline is finished with this lead, either way. */
    public function isClosed(): bool
    {
        return $this === self::Won || $this === self::Lost;
    }

    /** Only a loss has to be explained. */
    public function requiresReason(): bool
    {
        return $this === self::Lost;
    }

    /**
     * The statuses that count as still live, for the dashboard's open-pipeline
     * figures.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $status): bool => ! $status->isClosed(),
        ));
    }

    /**
     * The open statuses as their stored values.
     *
     * Exists so a plain query builder can express "still open" without the
     * model scope: Filament hands resources a `Builder<Model>`, which cannot
     * resolve `scopeOpen`, and duplicating the condition at each call site
     * would be two places to get it wrong.
     *
     * @return list<string>
     */
    public static function openValues(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::open());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
