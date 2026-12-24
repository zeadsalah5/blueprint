<?php

declare(strict_types=1);

namespace Finishing\Content\Data;

use Finishing\Content\Enums\BlockType;
use Finishing\Core\Data\ImageData;

/** A fixed page ready to print. The last four names are the ones `x-blog.body` reads. */
final class PageData
{
    /**
     * @param  list<array{id: string, text: string, level: int}>  $headings
     * @param  list<array{0: BlockType, 1: array<string, mixed>}>  $blocks
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $excerpt,
        public readonly ?string $updatedOn,
        public readonly array $headings,
        public readonly array $blocks,
        public readonly ImageData $cover,
        public readonly string $placeholder,
    ) {}
}
