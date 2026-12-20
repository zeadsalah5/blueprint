<?php

declare(strict_types=1);

namespace Finishing\Content\Data;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The blog home or a category page.
 *
 * `featured` is null on a category page and on a searched listing: a
 * highlighted article that is not in the list below it reads as a mistake.
 */
final class BlogIndexData
{
    /**
     * @param  LengthAwarePaginator<int, ArticleCardData>  $posts
     * @param  list<array{name: string, url: string, description: string|null, icon: string|null, count: int}>  $categories
     * @param  list<ArticleCardData>  $popular
     */
    public function __construct(
        public readonly LengthAwarePaginator $posts,
        public readonly ?ArticleCardData $featured,
        public readonly array $categories,
        public readonly array $popular,
    ) {}

    public function isEmpty(): bool
    {
        return $this->posts->total() === 0;
    }
}
