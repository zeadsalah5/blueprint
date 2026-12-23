<?php

declare(strict_types=1);

namespace Finishing\Crm\Enums;

/**
 * Which door the lead came through.
 *
 * This is the form or channel that produced the row, and it is set by the
 * code that creates the lead — never by the visitor, and never guessed from
 * the referrer. It answers "which of our own surfaces works", which is a
 * different question from "which marketing channel sent them", and that
 * second question is what the UTM and referrer columns on `leads` are for.
 *
 * Keeping the two apart is deliberate: a visitor can arrive from Google, read
 * three articles, and then use the WhatsApp button. The source is `whatsapp`
 * and the first touch is organic search, and a single column could only lie
 * about one of them.
 */
enum LeadSource: string
{
    /** The seven-step quote wizard. */
    case Quote = 'quote';

    /** The short form in the closing call-to-action band. */
    case QuickForm = 'quick_form';

    /** The contact page's form. */
    case Contact = 'contact';

    /** The cost calculator (phase 07). */
    case Calculator = 'calculator';

    /** Someone tapped the call button. Recorded by hand by whoever answered. */
    case Phone = 'phone';

    /** Came in over WhatsApp. */
    case Whatsapp = 'whatsapp';

    /** Entered by staff: a walk-in, a referral, an old customer calling back. */
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Quote => 'نموذج طلب عرض سعر',
            self::QuickForm => 'نموذج سريع',
            self::Contact => 'صفحة التواصل',
            self::Calculator => 'حاسبة التكلفة',
            self::Phone => 'مكالمة هاتفية',
            self::Whatsapp => 'واتساب',
            self::Manual => 'إدخال يدوي',
        };
    }

    /**
     * Whether a visitor's own submission produced this, as opposed to a member
     * of staff typing it in. Only the former carries attribution worth
     * trusting, and only the former should fire `generate_lead`.
     */
    public function isSelfService(): bool
    {
        return match ($this) {
            self::Quote, self::QuickForm, self::Contact, self::Calculator => true,
            self::Phone, self::Whatsapp, self::Manual => false,
        };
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
