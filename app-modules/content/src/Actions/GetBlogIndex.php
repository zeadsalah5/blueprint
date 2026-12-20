<?php

declare(strict_types=1);

namespace Finishing\Content\Actions;

use Finishing\Content\Data\ArticleCardData;
use Finishing\Content\Data\BlogIndexData;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The blog home and the category pages, which are the same page with one
 * filter applied.
 *
 * Search here is a `LIKE` over the title and excerpt, not the site search:
 * the board's box above the list filters these articles, and sending a
 * visitor to `/search` from inside the blog would lose their place.
 */
final class GetBlogIndex
{
    private const int PER_PAGE = 9;

    public function handle(string $locale, ?PostCategory $category = null, ?string $search = null, int $page = 1): BlogIndexData
    {
        $query = Post::query()
            ->published()
            ->with(['category', 'author', 'media'])
            ->latest('published_at');

        if ($category !== null) {
            $query->where('post_category_id', $category->id);
        }

        if ($search !== null && $search !== '') {
            // The title and excerpt are translatable JSON, so the match is
            // over the stored text of both languages. A visitor searching in
            // Arabic will not match an English-only excerpt by accident,
            // because the words differ.
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search).'%';

            $query->where(static function ($inner) use ($like): void {
                $inner->where('title', 'like', $like)->orWhere('excerpt', 'like', $like);
            });
        }

        /** @var LengthAwarePaginator<int, Post> $posts */
        $posts = $query->paginate(self::PER_PAGE, ['*'], 'page', $page)->withQueryString();

        return new BlogIndexData(
            posts: $posts->through(static fn (Post $post): ArticleCardData => ArticleCardData::forPost($post, $locale)),
            featured: $this->featured($locale, $category, $search),
            categories: $this->categories($locale),
            popular: $this->popular($locale, $category),
        );
    }

    private function featured(string $locale, ?PostCategory $category, ?string $search): ?ArticleCardData
    {
        if ($category !== null || ($search !== null && $search !== '')) {
            return null;
        }

        $post = Post::query()
            ->published()
            ->where('is_featured', true)
            ->with(['category', 'author', 'media'])
            ->latest('published_at')
            ->first();

        return $post === null ? null : ArticleCardData::forPost($post, $locale);
    }

    /**
     * The category cards, each with how many articles it holds.
     *
     * A category with nothing published in it is left out: the board's grid
     * promises articles behind every tile.
     *
     * @return list<array{name: string, url: string, description: string|null, icon: string|null, count: int}>
     */
    private function categories(string $locale): array
    {
        $out = [];

        $categories = PostCategory::query()
            ->where('is_active', true)
            ->withCount(['posts as published_count' => static fn ($query) => $query->published()])
            ->orderBy('sort')
            ->get();

        foreach ($categories as $category) {
            $count = (int) ($category->published_count ?? 0);

            if ($count === 0) {
                continue;
            }

            $description = trim((string) $category->getTranslation('description', $locale, false));

            $out[] = [
                'name' => (string) $category->getTranslation('name', $locale),
                'url' => lroute('blog.category', $category->slug, $locale),
                'description' => $description === '' ? null : $description,
                'icon' => $category->icon,
                'count' => $count,
            ];
        }

        return $out;
    }

    /**
     * The board's "الأكثر قراءة" band.
     *
     * There is no view counter yet, so this is the newest four rather than
     * the most-read — and it is labelled "الأحدث" on the page accordingly.
     * Inventing a popularity order nobody measured would be the same kind of
     * fiction as an invented statistic.
     *
     * @return list<ArticleCardData>
     */
    private function popular(string $locale, ?PostCategory $category): array
    {
        $query = Post::query()
            ->published()
            ->with(['category', 'author', 'media'])
            ->latest('published_at')
            ->limit(4);

        if ($category !== null) {
            $query->where('post_category_id', $category->id);
        }

        /** @var list<ArticleCardData> $cards */
        $cards = $query->get()
            ->map(static fn (Post $post): ArticleCardData => ArticleCardData::forPost($post, $locale))
            ->values()
            ->all();

        return $cards;
    }
}
