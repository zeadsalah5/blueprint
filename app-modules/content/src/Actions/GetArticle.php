<?php

declare(strict_types=1);

namespace Finishing\Content\Actions;

use Finishing\Catalog\Data\Site\Placeholder;
use Finishing\Content\Data\ArticleCardData;
use Finishing\Content\Data\ArticleData;
use Finishing\Content\Models\Author;
use Finishing\Content\Models\Post;
use Finishing\Content\Support\ArticleBody;
use Finishing\Core\Data\ImageData;

/**
 * Reads one article into the shape the template draws.
 *
 * The related-articles fallback is the chain the design kit specifies: three
 * from the same category, and if the category is thin, the newest from
 * anywhere. The page never shows an empty "مقالات ذات صلة" heading — the
 * template drops the band when this returns nothing.
 */
final class GetArticle
{
    public function handle(Post $post, string $locale): ArticleData
    {
        $body = $post->body ?? [];
        $author = $post->author;

        return new ArticleData(
            title: (string) $post->getTranslation('title', $locale),
            excerpt: $this->text($post, 'excerpt', $locale) ?? ArticleBody::lead($body, $locale),
            categoryName: (string) $post->category?->getTranslation('name', $locale),
            categoryUrl: $post->category === null ? '' : lroute('blog.category', $post->category->slug, $locale),
            authorName: $author === null ? null : (string) $author->getTranslation('name', $locale),
            authorRole: $author === null ? null : $this->text($author, 'role', $locale),
            authorBio: $author === null ? null : $this->text($author, 'bio', $locale),
            authorCredentials: $author?->credentialList($locale) ?? [],
            authorPortrait: $author === null
                ? new ImageData
                : ImageData::forMedia($author, Author::MEDIA_PORTRAIT, (string) $author->getTranslation('name', $locale)),
            publishedOn: $post->published_at?->timezone('Africa/Cairo')->translatedFormat('j F Y'),
            // Shown only when the article really was revised after publishing:
            // "حُدّث" on the same day it went live is noise.
            updatedOn: $this->updatedOn($post),
            readingMinutes: $post->reading_minutes,
            headings: ArticleBody::headings($body, $locale),
            blocks: ArticleBody::blocks($body),
            faqs: $post->faqList($locale),
            services: $this->services($post, $locale),
            related: $this->related($post, $locale),
            cover: ImageData::forMedia($post, Post::MEDIA_COVER, (string) $post->getTranslation('title', $locale), $locale),
            placeholder: Placeholder::forSlug($post->slug),
            url: lroute('blog.show', $post->slug, $locale),
            authorUrl: $author?->is_active ? lroute('authors.show', $author->slug, $locale) : null,
        );
    }

    private function updatedOn(Post $post): ?string
    {
        if ($post->published_at === null || $post->updated_at === null) {
            return null;
        }

        if ($post->updated_at->diffInHours($post->published_at, true) < 24) {
            return null;
        }

        return $post->updated_at->timezone('Africa/Cairo')->translatedFormat('j F Y');
    }

    /**
     * @return list<array{title: string, url: string}>
     */
    private function services(Post $post, string $locale): array
    {
        $out = [];

        foreach ($post->services as $service) {
            // An unpublished service has no page to link to.
            if (! $service->isPublished()) {
                continue;
            }

            $out[] = [
                'title' => (string) $service->getTranslation('name', $locale),
                'url' => lroute('services.show', $service->slug, $locale),
            ];
        }

        return $out;
    }

    /**
     * @return list<ArticleCardData>
     */
    private function related(Post $post, string $locale): array
    {
        $found = Post::query()
            ->published()
            ->whereKeyNot($post->getKey())
            ->where('post_category_id', $post->post_category_id)
            ->with(['category', 'author', 'media'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($found->count() < 3) {
            $more = Post::query()
                ->published()
                ->whereKeyNot($post->getKey())
                ->whereKeyNot($found->pluck('id')->all())
                ->with(['category', 'author', 'media'])
                ->latest('published_at')
                ->limit(3 - $found->count())
                ->get();

            $found = $found->concat($more);
        }

        /** @var list<ArticleCardData> $cards */
        $cards = $found
            ->map(static fn (Post $one): ArticleCardData => ArticleCardData::forPost($one, $locale))
            ->values()
            ->all();

        return $cards;
    }

    /**
     * One translated field, or null.
     *
     * `getTranslation(..., useFallback: false)` answers null when the editor
     * left that language blank — which is the whole point of asking without a
     * fallback, so the caller can drop the section rather than print the
     * other language's text.
     */
    private function text(Post|Author $model, string $key, string $locale): ?string
    {
        $value = $model->getTranslation($key, $locale, false);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
