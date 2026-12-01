<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

/**
 * The brand ramps, mirrored from resources/css/tokens.css for the PHP side.
 *
 * CLAUDE.md forbids hard-coded colours in templates; Filament needs its palette
 * as PHP arrays, so this class is the single place the two representations
 * meet. tokens.css stays the source of truth: if a value changes there, change
 * it here in the same commit.
 *
 * Filament expects the shades 50 through 950. tokens.css stops at 900, so the
 * 950 entries below are extrapolated one step darker and are not design tokens.
 */
final class BrandPalette
{
    /**
     * Forest green. --color-brand #354A40 is shade 600, which is what Filament
     * uses for primary buttons and links.
     *
     * @return array<int, string>
     */
    public static function forest(): array
    {
        return [
            50 => '#EEF2EF',
            100 => '#DCE5DF',
            200 => '#B9C9C0',
            300 => '#8FA698',
            400 => '#64806F',
            500 => '#4A6455',
            600 => '#354A40',
            700 => '#293B33',
            800 => '#1F2D27',
            900 => '#161F1B',
            950 => '#0E1411',
        ];
    }

    /**
     * Warm neutral. --color-canvas #F5F3EE is shade 50.
     *
     * @return array<int, string>
     */
    public static function stone(): array
    {
        return [
            50 => '#F5F3EE',
            100 => '#EFEDE7',
            200 => '#E9E5DC',
            300 => '#DFDDD5',
            400 => '#CFCBC1',
            500 => '#9EA39D',
            600 => '#747A74',
            700 => '#5E645E',
            800 => '#3B423E',
            900 => '#252D29',
            950 => '#1E2522',
        ];
    }

    /**
     * Clay. Lines, markers and focus only - never a button fill, never body
     * text. --color-clay #A8785E is shade 400.
     *
     * @return array<int, string>
     */
    public static function clay(): array
    {
        return [
            50 => '#F6EFEA',
            100 => '#E7D8CE',
            200 => '#D9B9A4',
            300 => '#C49478',
            400 => '#A8785E',
            500 => '#8A5F48',
            600 => '#6E4A37',
            700 => '#5A3C2D',
            800 => '#452E22',
            900 => '#2F2018',
            950 => '#1C130E',
        ];
    }

    /**
     * Semantic colours. Always paired with an icon or a label, never colour
     * alone, so the meaning survives for colour-blind users.
     *
     * @return array<string, string>
     */
    public static function semantic(): array
    {
        return [
            'success' => '#287A5B',
            'warning' => '#B7791F',
            'danger' => '#B74843',
            'info' => '#416C8A',
        ];
    }
}
