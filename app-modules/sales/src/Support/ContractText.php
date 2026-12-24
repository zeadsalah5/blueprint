<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

/** The owner's wording with one customer's details in it. */
final class ContractText
{
    public const array VARIABLES = [
        'رقم_العقد', 'رقم_العرض', 'التاريخ', 'اسم_الشركة',
        'اسم_العميل', 'موبايل_العميل', 'ايميل_العميل', 'الإجمالي',
    ];

    /**
     * @return list<string>
     */
    public static function placeholders(): array
    {
        return array_map(static fn (string $name): string => '{'.$name.'}', self::VARIABLES);
    }

    /**
     * One pass, so a customer whose name looks like a variable stays a name.
     *
     * @param  array<value-of<self::VARIABLES>, string>  $values
     */
    public static function fill(string $body, array $values): string
    {
        $map = [];

        foreach ($values as $name => $value) {
            $map['{'.$name.'}'] = $value;
        }

        return strtr($body, $map);
    }
}
