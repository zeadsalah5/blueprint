<?php

declare(strict_types=1);

namespace Finishing\Crm\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An Egyptian mobile number, in any of the shapes people actually type it.
 *
 * The canonical form is `01` then the network digit then eight more:
 * `01[0125]xxxxxxxx`, eleven digits. Visitors also paste `+201…`, `00201…`
 * and numbers full of spaces or dashes, and rejecting those would be
 * rejecting a real customer over punctuation. So the rule normalises first
 * and validates second, and `normalise()` is public because the Action stores
 * the canonical form rather than whatever was typed — otherwise the same
 * person reaches us as three different leads.
 *
 * Arabic-Indic digits (٠١٢…) are folded too: an Arabic keyboard produces them
 * by default and the visitor has no idea they are different characters.
 *
 * The `+20` prefix is kept LTR in the markup rather than here; that is a
 * direction problem, not a validation one (see the board's phone field).
 */
final class EgyptianMobile implements ValidationRule
{
    /** The four networks: Vodafone 010, Etisalat 011, Orange 012, WE 015. */
    private const string PATTERN = '/^01[0125][0-9]{8}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            $fail('validation.crm.mobile')->translate();

            return;
        }

        if (preg_match(self::PATTERN, self::normalise((string) $value)) !== 1) {
            $fail('validation.crm.mobile')->translate();
        }
    }

    /**
     * The number as it should be stored: eleven digits beginning `01`.
     *
     * Returns the input's digits unchanged when it cannot be read as an
     * Egyptian mobile, so the validator — not this method — is what rejects.
     * A normaliser that threw would make the error message its caller's
     * problem.
     */
    public static function normalise(string $value): string
    {
        $digits = self::digits($value);

        // 00201xxxxxxxxx and +201xxxxxxxxx both carry the country code.
        if (str_starts_with($digits, '0020')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        // A country code strips the trunk zero with it: 201012345678 becomes
        // 1012345678, which needs the zero back.
        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    /**
     * Every digit in the string, with Arabic-Indic and Eastern Arabic-Indic
     * numerals folded to ASCII, and all punctuation dropped.
     */
    private static function digits(string $value): string
    {
        $value = strtr(trim($value), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return preg_replace('/\D+/', '', $value) ?? '';
    }
}
