<?php

declare(strict_types=1);

namespace Finishing\Content\Data;

use Finishing\Content\Enums\BlockType;
use Finishing\Core\Data\FaqData;
use Finishing\Core\Data\ImageData;

/**
 * One article, ready to render.
 *
 * `headings` is built on the server so the table of contents is part of the
 * HTML a crawler and a visitor with no JavaScript both get; the scroll-spy
 * that highlights the current entry is the only part that needs a script.
 */
final class ArticleData
{
    /**
     * @param  list<array{id: string, text: string, level: int}>  $headings
     * @param  list<array{0: BlockType, 1: array<string, mixed>}>  $blocks
     * @param  list<FaqData>  $faqs
     * @param  list<string>  $authorCredentials
     * @param  list<array{title: string, url: string}>  $services
     * @param  list<ArticleCardData>  $related
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $excerpt,
        public readonly string $categoryName,
        public readonly string $categoryUrl,
        public readonly ?string $authorName,
        public readonly ?string $authorRole,
        public readonly ?string $authorBio,
        public readonly array $authorCredentials,
        public readonly ImageData $authorPortrait,
        public readonly ?string $publishedOn,
        public readonly ?string $updatedOn,
        public readonly int $readingMinutes,
        public readonly array $headings,
        public readonly array $blocks,
        public readonly array $faqs,
        public readonly array $services,
        public readonly array $related,
        public readonly ImageData $cover,
        public readonly string $placeholder,
        public readonly string $url,
        public readonly ?string $authorUrl = null,
    ) {}

    /**
     * The TOC is only worth a rail of its own past two entries; below that
     * the board drops it and widens the reading column.
     */
    public function hasToc(): bool
    {
        return count($this->headings) > 2;
    }

    public function hasAuthor(): bool
    {
        return $this->authorName !== null && $this->authorName !== '';
    }
}
