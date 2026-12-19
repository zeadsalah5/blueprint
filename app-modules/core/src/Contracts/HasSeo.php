<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

/**
 * A record the public site serves at a URL of its own.
 *
 * The `seo` module builds meta tags, JSON-LD and sitemaps for every one of
 * these, and it must do so without importing a catalog or content model
 * (CLAUDE.md). This contract is the whole of what it is allowed to know: where
 * the record lives, whether it may be indexed, and what to fall back to when
 * an editor has not written a title.
 *
 * It lives in `core` for the same reason `HasPublicImages` does — every module
 * may depend on `core`, and `seo` may not depend on any of them.
 */
interface HasSeo
{
    /**
     * The public route's name without its locale prefix, e.g. `services.show`.
     * `lroute()` prepends the locale.
     */
    public function seoRouteName(): string;

    /**
     * @return array<string, mixed>|string|int the route's parameters
     */
    public function seoRouteParameters(): array|string|int;

    /**
     * Whether the public site may serve this record at all.
     *
     * False means two things at once: the page answers 404, and the record is
     * absent from every sitemap. One flag, so the two can never disagree.
     */
    public function isSeoIndexable(): bool;

    /**
     * The translations that decide whether an hreflang pair may be published.
     *
     * Usually the record's name. A locale whose value is missing or blank gets
     * no alternate: advertising one would point a crawler at a URL that serves
     * the other language's text.
     *
     * @return array<string, string|null> keyed by locale
     */
    public function seoTranslations(): array;

    /**
     * What the page's title should be when the editor has written none.
     */
    public function seoFallbackTitle(string $locale): string;

    /**
     * What the meta description should be when the editor has written none.
     * Null is a legitimate answer: no description beats an invented one.
     */
    public function seoFallbackDescription(string $locale): ?string;

    /**
     * The media collection holding the image a share card should use, or null
     * when the record has no image of its own.
     */
    public function seoImageCollection(): ?string;

    /**
     * When the record last changed in a way a crawler should care about —
     * `<lastmod>` in the sitemap.
     */
    public function seoLastModified(): ?\DateTimeInterface;
}
