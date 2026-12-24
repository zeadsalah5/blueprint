<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use InvalidArgumentException;
use JsonException;

/**
 * The cost auditor's rates, as exact integers.
 *
 * Amounts are piasters and ratios are basis points (0.15 is 1500), so no
 * figure on the page ever passes through a float. The JSON file keeps the
 * pounds and decimals a person reads.
 *
 * @immutable
 */
final class AuditorRates
{
    /** Every rate the formulas need, grouped and worded as the panel shows them. */
    public const array GROUPS = [
        'هوامش التعاقد' => [
            'supervision_rate' => 'نسبة الإشراف (التكلفة الفعلية)',
            'package_rate' => 'هامش الباقة',
            'range_variance' => 'مدى التقدير (± حول الإجمالي)',
        ],
        'معامل مستوى التشطيب' => [
            'lux' => 'لوكس',
            'super_lux' => 'سوبر لوكس',
            'ultra_lux' => 'ألترا سوبر لوكس',
        ],
        'أسعار المتر' => [
            'plaster_red_brick' => 'المحارة (طوب أحمر)',
            'plaster_semi_finished' => 'معالجة المحارة (نص تشطيب)',
            'demolition_renovation' => 'التكسير (إعادة تشطيب)',
            'elec_rough' => 'تأسيس الكهرباء',
            'elec_rough_semi_factor' => 'نسبة تأسيس الكهرباء في نص التشطيب',
            'elec_finish' => 'تشطيب الكهرباء',
            'flooring' => 'الأرضيات',
            'painting' => 'الدهانات',
            'gypsum' => 'الجبسمبورد',
        ],
        'أسعار الوحدات' => [
            'bath_rough' => 'تأسيس الحمام',
            'bath_rough_semi_factor' => 'نسبة تأسيس الحمام في نص التشطيب',
            'bath_finish' => 'تشطيب الحمام',
            'kitchen_rough' => 'تأسيس المطبخ',
            'kitchen_rough_semi_factor' => 'نسبة تأسيس المطبخ في نص التشطيب',
            'kitchen_finish' => 'تشطيب المطبخ',
            'door_unit' => 'الباب الداخلي',
        ],
        'البنود المخفية' => [
            'ac_piping_per_unit' => 'تأسيس التكييف (للجهاز)',
            'waterproofing_per_wet_area' => 'العزل واختبار الضغط (للحمام أو المطبخ)',
            'hauling_per_sqm_with_elevator' => 'التشوين والرتش بأسانسير (للمتر)',
            'hauling_per_sqm_no_elevator' => 'التشوين والرتش بدون أسانسير (للمتر)',
            'extra_elec_points_per_sqm' => 'نقاط الكهرباء الإضافية واللوحة (للمتر)',
            'aluminum_per_sqm' => 'الألوميتال العازل (للمتر)',
            'design_3d_per_sqm' => 'التصميم 3D (للمتر)',
            'compound_permits_fixed' => 'تصاريح الكمبوند (مبلغ ثابت)',
            'accessories_base' => 'الإكسسوارات (أساسي)',
            'accessories_per_bath' => 'الإكسسوارات (لكل حمام)',
        ],
        'حدود فاحص المقايسات' => [
            'high_risk_ratio' => 'خطر مرتفع لو العرض أقل من',
            'overpriced_ratio' => 'سعر مرتفع لو العرض أعلى من',
        ],
    ];

    private const array RATIOS = [
        'supervision_rate', 'package_rate', 'range_variance', 'lux', 'super_lux', 'ultra_lux',
        'elec_rough_semi_factor', 'bath_rough_semi_factor', 'kitchen_rough_semi_factor',
        'high_risk_ratio', 'overpriced_ratio',
    ];

    /**
     * @param  array<string, int>  $values
     */
    private function __construct(
        public readonly array $values,
        public readonly string $lastUpdated,
    ) {}

    /**
     * @param  array<array-key, mixed>  $values  piasters and basis points, by key
     */
    public static function fromStored(array $values, string $lastUpdated): self
    {
        $clean = [];

        foreach (self::keys() as $key) {
            $value = $values[$key] ?? null;

            if (! is_int($value) || $value < 0) {
                throw new InvalidArgumentException("The auditor rate [{$key}] is missing or below zero.");
            }

            $clean[$key] = $value;
        }

        if ($clean['range_variance'] >= 10_000 || $clean['high_risk_ratio'] > $clean['overpriced_ratio']) {
            throw new InvalidArgumentException('The auditor range or risk limits contradict each other.');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $lastUpdated) !== 1) {
            throw new InvalidArgumentException('The auditor rates carry no valid date.');
        }

        return new self($clean, $lastUpdated);
    }

    /** The file shipped with the code: the first values, and the fallback. */
    public static function fromFile(): self
    {
        $path = dirname(__DIR__, 2).'/config/pricing_config.json';

        try {
            $config = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('pricing_config.json is not valid JSON.', previous: $e);
        }

        $values = [];

        foreach ((array) $config as $key => $value) {
            foreach (is_array($value) ? $value : [$key => $value] as $name => $number) {
                if (is_int($number) || is_float($number)) {
                    $values[$name] = (int) round($number * (self::isRatio((string) $name) ? 10_000 : 100));
                }
            }
        }

        return self::fromStored($values, (string) ($config['last_updated'] ?? ''));
    }

    public function get(string $key): int
    {
        return $this->values[$key] ?? throw new InvalidArgumentException("Unknown auditor rate [{$key}].");
    }

    public static function isRatio(string $key): bool
    {
        return in_array($key, self::RATIOS, true);
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_merge(...array_map(array_keys(...), array_values(self::GROUPS)));
    }
}
