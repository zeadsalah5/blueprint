<?php

declare(strict_types=1);

namespace Finishing\Core\Settings;

use Finishing\Core\Data\FaqData;
use Finishing\Core\Data\IconItemData;
use Finishing\Core\Data\StepData;
use Finishing\Core\Support\LocalisedList;
use Spatie\LaravelSettings\Settings;

/**
 * The editorial content of the public site that is not a catalogue record:
 * the hero, the "who we are" block, what the company commits to, how it
 * works, the property types it takes on, and the site-wide FAQ.
 *
 * Shape rule (ADR 34): **anything whose order is visible is stored as a list,
 * never as a keyed map.** Phase 02 found MySQL 8 reordering JSON object keys
 * where MariaDB preserves them, so a map would have put the hero's three
 * promises in one order locally and another in production. Every ordered
 * property here is a `list<...>` and its position in the array is the order.
 *
 * Translation rule: spatie/laravel-settings resolves `@var` docblocks and
 * casts only to primitive leaves, so a translatable list cannot nest a
 * locale map. Each list item therefore carries flat per-locale keys —
 * `title_ar`, `title_en` — exactly as the service page's Builder blocks do
 * (ADR 28). Single values stay the simpler `locale => text` map that
 * `CompanySettings` already uses.
 *
 * The lists are annotated `@phpstan-var`, not `@var`, on purpose. The package
 * reads `@var` and builds a cast from it, and a nested list is one level too
 * deep for its resolver: it tries to wrap a cast that does not exist and dies
 * with a TypeError on the first read. `@phpstan-var` keeps Larastan's level-8
 * view of the shape while leaving the property as a plain `array` the package
 * stores as JSON, which is what it needs to be.
 *
 * Nothing here is a fact about the world. Statistics live in
 * `CompanySettings::$verified_stats` and prices nowhere on this site, so no
 * field on this page can produce an invented number.
 */
class HomepageSettings extends Settings
{
    /** @var array<string, string> keyed by locale */
    public array $hero_eyebrow;

    /** @var array<string, string> */
    public array $hero_title;

    /** @var array<string, string> */
    public array $hero_text;

    /**
     * What a search result shows, when it should not be the hero's own words.
     *
     * @var array<string, string>
     */
    public array $seo_title;

    /** @var array<string, string> */
    public array $seo_description;

    /**
     * The caption under the hero image grid.
     *
     * @var array<string, string>
     */
    public array $hero_caption;

    /**
     * The strip below the hero: four things the company does.
     *
     * @phpstan-var list<array<string, string>> each: icon, title_ar, title_en, text_ar, text_en
     */
    public array $scope_items;

    /** @var array<string, string> */
    public array $about_title;

    /** @var array<string, string> */
    public array $about_text;

    /** @var array<string, string> */
    public array $about_quote;

    /**
     * The numbered "how we approach a job" list inside the about block.
     *
     * @phpstan-var list<array<string, string>> each: title_ar, title_en, text_ar, text_en
     */
    public array $about_steps;

    /**
     * What the customer can expect — the charcoal band on the homepage.
     *
     * @phpstan-var list<array<string, string>> each: icon, title_ar, title_en, text_ar, text_en
     */
    public array $strengths;

    /**
     * The process timeline, shared by the homepage and every area page.
     *
     * @phpstan-var list<array<string, string>> each: title_ar, title_en, text_ar, text_en
     */
    public array $process_steps;

    /**
     * The kinds of property the company works on. Generic across the site:
     * the service page and the area page both print this list.
     *
     * @phpstan-var list<array<string, string>> each: icon, title_ar, title_en, text_ar, text_en
     */
    public array $property_types;

    /**
     * The site-wide FAQ, on the homepage and the services and areas indexes.
     * A service or an area shows only the questions linked to its own record.
     *
     * @phpstan-var list<array<string, string>> each: question_ar, question_en, answer_ar, answer_en
     */
    public array $faqs;

    /**
     * Four lines that promise a visitor something: a free quote, a reply
     * within a day. The owner words them, and an empty one is not rendered.
     *
     * @var array<string, string> the quote form's title on the service pages
     */
    public array $quote_title;

    /** @var array<string, string> beside the quote form, on every page that has one */
    public array $quote_text;

    /** @var array<string, string> beside the homepage FAQ, above the contact buttons */
    public array $faq_text;

    /** @var array<string, string> under the contact page's H1, and its meta description */
    public array $contact_text;

    /**
     * The headings and short lines around the homepage's sections. A map, not
     * a list: the template fixes where each one goes.
     *
     * @phpstan-var array<string, array<string, string|null>> locale => key => text
     */
    public array $section_texts;

    public static function group(): string
    {
        return 'homepage';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [];
    }

    public function heroEyebrow(string $locale): ?string
    {
        return LocalisedList::translated($this->hero_eyebrow, $locale);
    }

    public function heroTitle(string $locale): ?string
    {
        return LocalisedList::translated($this->hero_title, $locale);
    }

    public function heroText(string $locale): ?string
    {
        return LocalisedList::translated($this->hero_text, $locale);
    }

    public function seoTitle(string $locale): ?string
    {
        return self::override($this->seo_title, $locale);
    }

    public function seoDescription(string $locale): ?string
    {
        return self::override($this->seo_description, $locale);
    }

    /**
     * No fallback to Arabic here, unlike the rest of this class: an English
     * page without its own title uses its own H1, never the Arabic title, and
     * a promise removed from the English page stays removed.
     *
     * @param  array<string, string|null>  $values
     */
    private static function override(array $values, string $locale): ?string
    {
        $value = trim((string) ($values[$locale] ?? ''));

        return $value === '' ? null : $value;
    }

    public function quoteTitle(string $locale): ?string
    {
        return self::override($this->quote_title, $locale);
    }

    public function quoteText(string $locale): ?string
    {
        return self::override($this->quote_text, $locale);
    }

    public function faqText(string $locale): ?string
    {
        return self::override($this->faq_text, $locale);
    }

    public function contactText(string $locale): ?string
    {
        return self::override($this->contact_text, $locale);
    }

    /** An empty line is not rendered, and English never borrows the Arabic. */
    public function sectionText(string $key, string $locale): ?string
    {
        return self::override([$locale => $this->section_texts[$locale][$key] ?? null], $locale);
    }

    public function heroCaption(string $locale): ?string
    {
        return LocalisedList::translated($this->hero_caption, $locale);
    }

    public function aboutTitle(string $locale): ?string
    {
        return LocalisedList::translated($this->about_title, $locale);
    }

    public function aboutText(string $locale): ?string
    {
        return LocalisedList::translated($this->about_text, $locale);
    }

    public function aboutQuote(string $locale): ?string
    {
        return LocalisedList::translated($this->about_quote, $locale);
    }

    /**
     * @return list<IconItemData>
     */
    public function scopeItems(string $locale): array
    {
        return LocalisedList::iconItems($this->scope_items, $locale);
    }

    /**
     * @return list<IconItemData>
     */
    public function strengths(string $locale): array
    {
        return LocalisedList::iconItems($this->strengths, $locale);
    }

    /**
     * @return list<IconItemData>
     */
    public function propertyTypes(string $locale): array
    {
        return LocalisedList::iconItems($this->property_types, $locale);
    }

    /**
     * @return list<StepData>
     */
    public function aboutSteps(string $locale): array
    {
        return LocalisedList::steps($this->about_steps, $locale);
    }

    /**
     * @return list<StepData>
     */
    public function processSteps(string $locale): array
    {
        return LocalisedList::steps($this->process_steps, $locale);
    }

    /**
     * @return list<FaqData>
     */
    public function faqs(string $locale): array
    {
        return LocalisedList::faqs($this->faqs, $locale);
    }
}
