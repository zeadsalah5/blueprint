<?php

declare(strict_types=1);

namespace App\Support;

use Finishing\Catalog\Actions\GetActiveRegions;
use Finishing\Catalog\Actions\GetServicesIndex;
use Finishing\Catalog\Data\Site\RegionData;
use Finishing\Catalog\Data\Site\ServicesIndexData;
use Finishing\Content\Enums\PageKey;
use Finishing\Content\Models\Page;
use Finishing\Content\Models\Post;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Settings\HomepageSettings;
use Finishing\Core\Support\PhoneNumber;
use Finishing\Portfolio\Models\ShowcaseProject;

/**
 * The data every public page's chrome needs: the company, the navigation and
 * the coverage.
 *
 * Registered as a scoped singleton, so the header's mega menu, the footer's
 * service list, the mobile drawer and the quote form's selects are built from
 * one set of queries per request instead of one per component. A page that
 * also needs the service list — the services index — asks this rather than
 * running the Action again.
 *
 * Nothing is loaded until something asks for it: an error page that renders no
 * header queries nothing at all.
 */
final class SiteChrome
{
    private ?ServicesIndexData $services = null;

    private ?bool $hasPosts = null;

    private ?bool $hasProjects = null;

    /** @var list<PageKey>|null */
    private ?array $pages = null;

    /** @var list<RegionData>|null */
    private ?array $regions = null;

    public function __construct(
        private readonly GetServicesIndex $servicesIndex,
        private readonly GetActiveRegions $activeRegions,
        private readonly CompanySettings $company,
        private readonly HomepageSettings $homepage,
    ) {}

    public function services(): ServicesIndexData
    {
        return $this->services ??= $this->servicesIndex->handle(app()->getLocale());
    }

    /**
     * @return list<RegionData>
     */
    public function regions(): array
    {
        return $this->regions ??= $this->activeRegions->handle(app()->getLocale());
    }

    public function company(): CompanySettings
    {
        return $this->company;
    }

    public function homepage(): HomepageSettings
    {
        return $this->homepage;
    }

    /**
     * The fixed pages a visitor can open in this language.
     *
     * @return list<PageKey>
     */
    public function pages(): array
    {
        return $this->pages ??= array_values(Page::query()->published()->orderBy('id')->get()
            ->filter(static fn (Page $page): bool => $page->speaks(app()->getLocale()))
            ->map(static fn (Page $page): PageKey => $page->key)
            ->all());
    }

    /** Whether the blog has anything on it, which is when the menu links to it. */
    public function hasPosts(): bool
    {
        return $this->hasPosts ??= Post::query()->published()->exists();
    }

    public function hasProjects(): bool
    {
        return $this->hasProjects ??= ShowcaseProject::query()->published()->exists();
    }

    public function hasPage(PageKey $key): bool
    {
        return in_array($key, $this->pages(), true);
    }

    /**
     * Every active area name, flat — for anything that only displays them.
     *
     * @return list<string>
     */
    public function areaNames(): array
    {
        return array_values($this->areaOptions());
    }

    /**
     * The area select's options, as `slug => name`.
     *
     * Slugs, not ids. A form that posted `area_id=37` would put a sequential
     * internal key in public markup, which is the thing the ULID rule exists
     * to avoid, and the id would mean nothing to anyone reading the request.
     * The controller resolves the slug, which also fails safely: an unknown
     * slug is a validation error rather than a foreign-key explosion.
     *
     * @return array<string, string>
     */
    public function areaOptions(): array
    {
        $out = [];

        foreach ($this->regions() as $region) {
            foreach ($region->areas as $area) {
                $out[$area->slug] = $area->name;
            }
        }

        return $out;
    }

    /**
     * The service select's options, as `slug => name`.
     *
     * @return array<string, string>
     */
    public function serviceOptions(): array
    {
        $out = [];

        foreach ($this->services()->all() as $service) {
            $out[$service->slug] = $service->name;
        }

        return $out;
    }

    /** The company's name in this language, for the graphs that point at it. */
    public function companyName(): string
    {
        $name = trim((string) ($this->company->name[app()->getLocale()] ?? ''));

        return $name !== '' ? $name : (string) __('brand');
    }

    /**
     * A `tel:` href, or null when the owner has not entered a number — in
     * which case every call button disappears rather than linking to nothing.
     */
    public function phoneHref(): ?string
    {
        $phone = $this->company->primaryPhone();

        if ($phone === null || trim($phone) === '') {
            return null;
        }

        return 'tel:'.PhoneNumber::international($phone);
    }

    public function whatsappHref(): ?string
    {
        $number = $this->company->whatsapp;

        if ($number === null || trim($number) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $number) ?? '';

        if ($digits === '') {
            return null;
        }

        // Local Egyptian numbers are stored as 01…; wa.me needs E.164 without
        // the plus, so a leading 0 becomes the country code.
        if (str_starts_with($digits, '0')) {
            $digits = '20'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits;
    }

    public function emailHref(): ?string
    {
        $email = $this->company->emails[0] ?? null;

        if (! is_string($email) || trim($email) === '') {
            return null;
        }

        return 'mailto:'.trim($email);
    }
}
