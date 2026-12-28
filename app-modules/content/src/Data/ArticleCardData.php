<?php

declare(strict_types=1);

namespace Finishing\Content\Data;

use Finishing\Catalog\Data\Site\Placeholder;
use Finishing\Content\Models\Post;
use Finishing\Core\Data\ImageData;
use Spatie\LaravelData\Data;

/**
 * One article as a card: the blog grid, the related band, a service page's
 * reading list.
 */
class ArticleCardData extends Data
{
    public function __construct(
        public string $title,
        public string $url,
        public ?string $excerpt,
        public string $categoryName,
        public string $categoryUrl,
        public ?string $authorName,
        public ?string $publishedOn,
        public int $readingMinutes,
        public ImageData $image,
        public string $placeholder,
    ) {}

    /**
     * Not `from()`: spatie/laravel-data reserves that name (see
     * ProjectCardData).
     */
    public static function forPost(Post $post, string $locale): self
    {
        $excerpt = trim((string) $post->getTranslation('excerpt', $locale, false));

        return new self(
            title: (string) $post->getTranslation('title', $locale),
            url: lroute('blog.show', $post->slug, $locale),
            excerpt: $excerpt === '' ? null : $excerpt,
            categoryName: (string) $post->category?->getTranslation('name', $locale),
            categoryUrl: $post->category === null ? '' : lroute('blog.category', $post->category->slug, $locale),
            authorName: $post->author === null ? null : (string) $post->author->getTranslation('name', $locale),
            // Cairo time, as everything the visitor reads is (CLAUDE.md).
            publishedOn: $post->published_at?->timezone('Africa/Cairo')->translatedFormat('j F Y'),
            readingMinutes: $post->reading_minutes,
            image: ImageData::forMedia($post, Post::MEDIA_COVER, (string) $post->getTranslation('title', $locale), $locale),
            placeholder: Placeholder::forSlug($post->slug),
        );
    }
}
