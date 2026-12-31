<?php

declare(strict_types=1);

namespace Finishing\Seo\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Data\ImageData;
use Finishing\Core\Models\SiteImage;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Support\Locales;
use Finishing\Seo\Contracts\HasSeoMeta;
use Finishing\Seo\Data\SeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Models\SeoMeta;
use Finishing\Seo\Schema\BusinessSchema;
use Finishing\Seo\Schema\PageSchema;
use Finishing\Seo\Support\Robots;

/**
 * Turns a page's context into the one set of tags its <head> renders.
 *
 * The order of preference is the same everywhere and is the whole reason this
 * is an Action rather than a handful of helpers: what the editor typed in the
 * SEO tab, then what the record says about itself, then nothing. "Nothing" is
 * a real outcome — a missing meta description is better than a padded one,
 * and the page simply omits the tag.
 *
 * Titles get the company name appended, once, and only when it is not already
 * in the title. Descriptions are trimmed to the length a result actually
 * shows rather than left to be cut mid-word by Google.
 */
final class BuildSeoData implements Action
{
    /** Google renders roughly this much of a description. */
    private const int DESCRIPTION_LIMIT = 160;

    public function __construct(
        private readonly CompanySettings $company,
        private readonly BusinessSchema $business,
    ) {}

    public function handle(SeoPageContext $context): SeoData
    {
        $locale = app()->getLocale();
        $record = $context->record;
        $meta = $this->metaFor($context);

        $title = $this->title($context, $meta, $locale);
        $description = $this->description($context, $meta, $locale);
        $canonical = $context->canonical ?? $meta->canonical ?? url()->current();

        $indexable = $context->indexable && ($record === null || $record->isSeoIndexable());
        $alternates = $this->translated($context, $context->alternates);

        // A closed site wins over what an editor chose for one page, and so
        // does a page still in the other language: the choice is made once
        // per record, and it cannot vouch for a translation nobody wrote.
        $robots = match (true) {
            ! Robots::allowsIndexing() => Robots::BLOCKED,
            $this->translated($context, [$locale => $canonical]) === [] => Robots::NOINDEX,
            default => $meta->robots ?? Robots::for($indexable),
        };

        return new SeoData(
            title: $title,
            description: $description,
            canonical: $canonical,
            robots: $robots,
            // A page nobody should index should not advertise alternates
            // either: it would invite a crawler to the versions of a page it
            // has just been told to leave alone.
            // One language is not a pair.
            alternates: $indexable && count($alternates) > 1 ? $alternates : [],
            languages: $context->alternates,
            image: $this->image($context, $meta),
            graphs: $this->graphs($context, $locale, $meta),
            imageAlt: $this->imageAlt($context, $locale, $meta),
        );
    }

    /**
     * The URLs whose language the record is really written in. A page that is
     * not a record exists in every language by definition.
     *
     * @param  array<string, string>  $urls  keyed by locale
     * @return array<string, string>
     */
    private function translated(SeoPageContext $context, array $urls): array
    {
        if ($context->record === null) {
            return $urls;
        }

        return array_intersect_key($urls, array_filter(
            $context->record->seoTranslations(),
            static fn (?string $text): bool => $text !== null && trim($text) !== '',
        ));
    }

    private function metaFor(SeoPageContext $context): ?SeoMeta
    {
        $record = $context->record;

        if (! $record instanceof HasSeoMeta) {
            return null;
        }

        return $record->seoMetaOrNull();
    }

    private function title(SeoPageContext $context, ?SeoMeta $meta, string $locale): string
    {
        $title = $meta?->override('title', $locale)
            ?? $context->title
            ?? $context->record?->seoFallbackTitle($locale)
            ?? '';

        $brand = $this->brand($locale);

        if ($brand === null || $title === '') {
            return $title !== '' ? $title : ($brand ?? '');
        }

        // The editor may already have written the company name into the
        // title; appending it again is the classic duplicated-brand result.
        if (str_contains($title, $brand)) {
            return $title;
        }

        return $title.' — '.$brand;
    }

    private function description(SeoPageContext $context, ?SeoMeta $meta, string $locale): ?string
    {
        $description = $meta?->override('description', $locale)
            ?? $context->description
            ?? $context->record?->seoFallbackDescription($locale);

        if ($description === null) {
            return null;
        }

        $description = trim((string) preg_replace('/\s+/u', ' ', $description));

        if ($description === '') {
            return null;
        }

        if (mb_strlen($description) <= self::DESCRIPTION_LIMIT) {
            return $description;
        }

        // Cut on a word boundary and mark the cut, rather than letting the
        // result page sever a word.
        $cut = mb_substr($description, 0, self::DESCRIPTION_LIMIT - 1);
        $lastSpace = mb_strrpos($cut, ' ');

        return rtrim($lastSpace === false ? $cut : mb_substr($cut, 0, $lastSpace), " \t\n\r،,.").'…';
    }

    private function image(SeoPageContext $context, ?SeoMeta $meta): ?string
    {
        $override = $meta?->ogImageUrl();

        if ($override !== null) {
            return $override;
        }

        $record = $context->record;
        $collection = $record?->seoImageCollection();

        if ($record instanceof HasPublicImages && $collection !== null) {
            $own = $record->shareImageUrl();

            if ($own !== null) {
                return $own;
            }
        }

        return $this->siteImage()?->shareImageUrl();
    }

    /** The editor's description of the record's own image; an override image has none. */
    private function imageAlt(SeoPageContext $context, string $locale, ?SeoMeta $meta): ?string
    {
        $record = $context->record;
        $collection = $record?->seoImageCollection();

        if ($meta?->ogImageUrl() !== null) {
            return null;
        }

        if ($record instanceof HasPublicImages && $collection !== null && $record->hasMedia($collection)) {
            return ImageData::forMedia($record, $collection, locale: $locale)->alt;
        }

        $site = $this->siteImage();

        return $site === null ? null : ImageData::forMedia($site, SiteImage::HERO_MAIN, locale: $locale)->alt;
    }

    /** The homepage's picture, for a page that has none of its own. */
    private function siteImage(): ?SiteImage
    {
        return once(static fn (): ?SiteImage => SiteImage::query()->with('media')->where('key', SiteImage::HOMEPAGE)->first());
    }

    /**
     * @return list<string> encoded JSON-LD documents
     */
    private function graphs(SeoPageContext $context, string $locale, ?SeoMeta $meta): array
    {
        $graphs = [];

        if ($context->withBusiness) {
            $home = lroute('home');
            $graphs[] = $this->business->organization($locale, $context->areasServed);
            $graphs[] = $this->business->website($locale, $home);
        }

        $graphs[] = PageSchema::breadcrumbs($context->crumbs);

        foreach ($context->graphs as $graph) {
            $graphs[] = $graph;
        }

        // An editor's raw override is merged last, so it wins over anything
        // the builders produced for the same key.
        $overrides = $meta?->schema_overrides;
        if (is_array($overrides) && $overrides !== []) {
            $graphs[] = $overrides;
        }

        $out = [];

        foreach ($graphs as $graph) {
            if ($graph === []) {
                continue;
            }

            $encoded = json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($encoded !== false) {
                $out[] = $encoded;
            }
        }

        return $out;
    }

    private function brand(string $locale): ?string
    {
        foreach ([$locale, Locales::DEFAULT] as $try) {
            $name = trim((string) ($this->company->name[$try] ?? ''));

            if ($name !== '') {
                return $name;
            }
        }

        $fallback = trim((string) __('brand', [], $locale));

        return $fallback === '' ? null : $fallback;
    }
}
