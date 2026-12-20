<?php

declare(strict_types=1);

namespace Finishing\Content\Support;

use Finishing\Content\Enums\BlockType;
use Finishing\Core\Support\LocalisedList;

/**
 * Reads an article's Builder blocks.
 *
 * Everything that needs the body in a form other than "render it" comes
 * through here: the reading time stored on save, the table of contents built
 * server-side (the SEO rules forbid core content that depends on JS), the
 * plain text the search index holds, and the lead paragraph that stands in
 * for a missing meta description.
 *
 * Every method tolerates a malformed block rather than throwing. The body is
 * editor-entered JSON; one bad row should cost its own paragraph, not the
 * whole page.
 */
final class ArticleBody
{
    /** Arabic and English both read near enough this rate for an estimate. */
    private const int WORDS_PER_MINUTE = 200;

    /**
     * Minutes, rounded up, never zero for an article with any words in it.
     *
     * @param  array<int|string, mixed>  $blocks
     */
    public static function readingMinutes(array $blocks): int
    {
        $words = 0;

        foreach (self::blocks($blocks) as [$type, $data]) {
            if (! $type->isProse()) {
                continue;
            }

            // Count the Arabic text: it is the primary language, and counting
            // both would double every article's estimate.
            $words += self::wordCount(self::textOf($type, $data, 'ar'));
        }

        if ($words === 0) {
            return 0;
        }

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /**
     * The headings, in order, as `['id' => ..., 'text' => ..., 'level' => 2|3]`.
     *
     * Built here rather than in JavaScript: the board's TOC is part of the
     * page's content, and "core content must not depend on JS" is a rule, not
     * a preference.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<array{id: string, text: string, level: int}>
     */
    public static function headings(array $blocks, string $locale): array
    {
        $out = [];
        $seen = [];

        foreach (self::blocks($blocks) as [$type, $data]) {
            if (! $type->isHeading()) {
                continue;
            }

            $text = trim(self::translated($data, 'text', $locale) ?? '');

            if ($text === '') {
                continue;
            }

            $id = self::anchor($data, $text, $seen);

            $out[] = [
                'id' => $id,
                'text' => $text,
                'level' => $type === BlockType::Heading2 ? 2 : 3,
            ];
        }

        return $out;
    }

    /**
     * The opening paragraph, or null when the article has none.
     *
     * @param  array<int|string, mixed>  $blocks
     */
    public static function lead(array $blocks, string $locale): ?string
    {
        foreach (self::blocks($blocks) as [$type, $data]) {
            if ($type !== BlockType::Lead) {
                continue;
            }

            $text = trim(self::translated($data, 'text', $locale) ?? '');

            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    /**
     * Everything readable in the article, flattened, for the search index.
     *
     * @param  array<int|string, mixed>  $blocks
     */
    public static function plainText(array $blocks, string $locale): string
    {
        $parts = [];

        foreach (self::blocks($blocks) as [$type, $data]) {
            $text = trim(self::textOf($type, $data, $locale));

            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $parts)) ?? '');
    }

    /**
     * The stored rows, paired with their type, skipping anything unreadable.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<array{0: BlockType, 1: array<string, mixed>}>
     */
    public static function blocks(array $blocks): array
    {
        $out = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = BlockType::tryFrom(is_string($block['type'] ?? null) ? $block['type'] : '');

            if ($type === null) {
                continue;
            }

            $data = $block['data'] ?? [];

            $out[] = [$type, is_array($data) ? $data : []];
        }

        return $out;
    }

    /**
     * One block's readable text in one language — the union of every shape a
     * block stores text in, so the counter and the index need not each know
     * the sixteen types.
     *
     * @param  array<string, mixed>  $data
     */
    private static function textOf(BlockType $type, array $data, string $locale): string
    {
        return match ($type) {
            BlockType::MarkedParagraph => self::segments($data, $locale),
            BlockType::BulletList, BlockType::NumberedList => self::items($data, 'text', $locale),
            BlockType::Faq => self::faqText($data, $locale),
            BlockType::Table => self::tableText($data, $locale),
            default => implode(' ', array_filter([
                self::translated($data, 'text', $locale),
                self::translated($data, 'heading', $locale),
                self::translated($data, 'caption', $locale),
            ], static fn (?string $v): bool => $v !== null && $v !== '')),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function segments(array $data, string $locale): string
    {
        $parts = [];

        foreach (self::rows($data, 'segments') as $segment) {
            $value = self::translated($segment, 'text', $locale);

            if ($value !== null && $value !== '') {
                $parts[] = $value;
            }
        }

        // No space between segments: they are runs of one sentence, and the
        // editor's own spacing is inside them.
        return implode('', $parts);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function items(array $data, string $key, string $locale): string
    {
        $parts = [];

        foreach (self::rows($data, 'items') as $item) {
            $value = self::translated($item, $key, $locale);

            if ($value !== null && $value !== '') {
                $parts[] = $value;
            }
        }

        return implode(' ', $parts);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function faqText(array $data, string $locale): string
    {
        $parts = [];

        foreach (self::rows($data, 'items') as $item) {
            foreach (['question', 'answer'] as $key) {
                $value = self::translated($item, $key, $locale);

                if ($value !== null && $value !== '') {
                    $parts[] = $value;
                }
            }
        }

        return implode(' ', $parts);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function tableText(array $data, string $locale): string
    {
        $parts = [];

        foreach (self::rows($data, 'rows') as $row) {
            foreach (self::rows($row, 'cells') as $cell) {
                $value = self::translated($cell, 'text', $locale);

                if ($value !== null && $value !== '') {
                    $parts[] = $value;
                }
            }
        }

        return implode(' ', $parts);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private static function rows(array $data, string $key): array
    {
        $rows = $data[$key] ?? [];

        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * A `locale => text` leaf, falling back to Arabic — the shape every
     * Builder block stores a translated string in (ADR 37).
     *
     * @param  array<string, mixed>  $data
     */
    private static function translated(array $data, string $key, string $locale): ?string
    {
        $field = $data[$key] ?? null;

        return is_array($field) ? LocalisedList::translated($field, $locale) : null;
    }

    /**
     * The heading's anchor. The editor may set one — a stable anchor is what
     * keeps a shared `#link` working when the wording changes — and otherwise
     * it is derived, with a counter so two identical headings never collide.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, int>  $seen
     */
    private static function anchor(array $data, string $text, array &$seen): string
    {
        $given = $data['anchor'] ?? null;

        $base = is_string($given) && trim($given) !== ''
            ? self::slug(trim($given))
            : self::slug($text);

        if ($base === '') {
            $base = 'section';
        }

        $seen[$base] = ($seen[$base] ?? 0) + 1;

        return $seen[$base] === 1 ? $base : $base.'-'.$seen[$base];
    }

    /**
     * Laravel's `Str::slug` drops Arabic entirely, which would give every
     * Arabic heading the same empty anchor. This keeps the letters and
     * replaces only what a URL fragment cannot hold.
     */
    private static function slug(string $value): string
    {
        $value = preg_replace('/[\s\x{00A0}]+/u', '-', trim(mb_strtolower($value))) ?? '';
        $value = preg_replace('/[^\p{L}\p{N}_-]+/u', '', $value) ?? '';

        return trim($value, '-');
    }

    private static function wordCount(string $text): int
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return $text === '' ? 0 : count(explode(' ', $text));
    }
}
