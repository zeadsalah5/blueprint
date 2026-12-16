<?php

declare(strict_types=1);

namespace App\Support;

use Finishing\Catalog\Actions\GetActiveRegions;
use Finishing\Catalog\Actions\GetServicesIndex;
use Finishing\Catalog\Data\Site\RegionData;
use Finishing\Catalog\Data\Site\ServicesIndexData;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Settings\HomepageSettings;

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
     * Every active area name, flat — the quote form's area select.
     *
     * @return list<string>
     */
    public function areaNames(): array
    {
        $out = [];

        foreach ($this->regions() as $region) {
            foreach ($region->areas as $area) {
                $out[] = $area->name;
            }
        }

        return $out;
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

        return 'tel:'.preg_replace('/[^0-9+]/', '', $phone);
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
