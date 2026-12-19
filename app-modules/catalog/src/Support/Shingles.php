<?php

declare(strict_types=1);

namespace Finishing\Catalog\Support;

/**
 * Near-duplicate detection by Jaccard overlap over word shingles.
 *
 * Two landing pages are "the same page twice" when most of their three-word
 * sequences match. Comparing whole strings would miss the real failure mode —
 * a page copied from another with the area name swapped — because almost
 * every character still differs somewhere. Shingles catch it: swapping one
 * noun changes only the three shingles containing it.
 *
 * Pure PHP and no index: the set of published landing pages is small enough
 * that the gate can compare against all of them on one save, and anything
 * cleverer would need a vendor-specific full-text feature the portability
 * rule forbids (ADR 25).
 */
final class Shingles
{
    /** Three words is the usual compromise: shorter matches noise, longer misses paraphrase. */
    public const int SIZE = 3;

    /**
     * How alike two texts are, 0–100.
     *
     * Jaccard: shared shingles over total distinct shingles. Two empty texts
     * are 0, not 100 — an unwritten page is not a duplicate of another
     * unwritten one, it is simply not written, which is the word-count
     * check's business.
     */
    public static function similarity(string $left, string $right): int
    {
        $a = self::of($left);
        $b = self::of($right);

        if ($a === [] || $b === []) {
            return 0;
        }

        $intersection = count(array_intersect_key($a, $b));
        $union = count($a + $b);

        return (int) round($intersection / $union * 100);
    }

    /**
     * The distinct shingles of a text, as a set keyed by the shingle.
     *
     * Punctuation and Arabic diacritics are stripped first: a page that
     * differs only in its commas is the same page.
     *
     * @return array<string, true>
     */
    public static function of(string $text): array
    {
        $words = self::words($text);

        if (count($words) < self::SIZE) {
            // Too short to shingle; compare the words themselves so a
            // two-word intro is not silently treated as unique.
            $out = [];
            foreach ($words as $word) {
                $out[$word] = true;
            }

            return $out;
        }

        $out = [];

        for ($i = 0, $last = count($words) - self::SIZE; $i <= $last; $i++) {
            $out[implode(' ', array_slice($words, $i, self::SIZE))] = true;
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private static function words(string $text): array
    {
        // Arabic combining marks (harakat) carry no meaning for this
        // comparison and are written inconsistently.
        $text = (string) preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text);

        // Keep letters, digits and whitespace in any script; drop the rest.
        $text = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);

        $words = preg_split('/\s+/u', mb_strtolower(trim($text)), -1, PREG_SPLIT_NO_EMPTY);

        return $words === false ? [] : $words;
    }
}
