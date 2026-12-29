<?php

declare(strict_types=1);

namespace Finishing\Seo\Schema;

use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Support\Locales;
use Finishing\Core\Support\PhoneNumber;
use Spatie\SchemaOrg\HomeAndConstructionBusiness;
use Spatie\SchemaOrg\OpeningHoursSpecification;
use Spatie\SchemaOrg\Schema;

/**
 * Organization and HomeAndConstructionBusiness, built from CompanySettings
 * and from nothing else.
 *
 * This is the file where it would be easiest to invent something. A rating,
 * an address, a founding year and an employee count all make the snippet look
 * better, and Google rewards them — which is exactly why every one of them
 * here is conditional on the owner having entered it. A company with no
 * verified address emits no address; one with no reviews emits no
 * aggregateRating. Structured data is a claim made to a search engine in the
 * company's name, and a false one is worse than a missing one (CLAUDE.md).
 *
 * The address is additionally hidden whenever the company is a Service Area
 * Business, which is what Google requires of a contractor who works at the
 * customer's property rather than receiving visitors.
 */
final class BusinessSchema
{
    public function __construct(
        private readonly CompanySettings $company,
    ) {}

    /** One company, so one id: the Arabic home page's, whatever language the page is in. */
    public static function id(): string
    {
        return lroute('home', [], Locales::DEFAULT).'#organization';
    }

    /** The company as another graph points at it: the same type and id the homepage describes in full. */
    public static function reference(?string $name = null): HomeAndConstructionBusiness
    {
        $company = Schema::homeAndConstructionBusiness()->setProperty('@id', self::id());

        return $name === null ? $company : $company->name($name);
    }

    /**
     * @param  list<string>  $areasServed
     * @return array<string, mixed>
     */
    public function organization(string $locale, array $areasServed = []): array
    {
        $name = $this->translated($this->company->name, $locale);

        if ($name === null) {
            // No name, no Organization. An "@type: Organization" with no name
            // is a worse signal than none at all.
            return [];
        }

        $organization = Schema::homeAndConstructionBusiness()
            ->setProperty('@id', self::id())
            ->name($name)
            ->url(lroute('home', [], Locales::DEFAULT));

        $legal = $this->translated($this->company->legal_name, $locale);
        if ($legal !== null && $legal !== $name) {
            $organization->legalName($legal);
        }

        $description = $this->translated($this->company->intro, $locale);
        if ($description !== null) {
            $organization->description($description);
        }

        $phones = array_values(array_filter(
            $this->company->phones,
            static fn (string $phone): bool => trim($phone) !== '',
        ));
        if ($phones !== []) {
            $organization->telephone(PhoneNumber::international($phones[0]));
        }

        $emails = array_values(array_filter(
            $this->company->emails,
            static fn (string $email): bool => trim($email) !== '',
        ));
        if ($emails !== []) {
            $organization->email($emails[0]);
        }

        $socials = array_values(array_filter(
            $this->company->socials,
            static fn (string $url): bool => trim($url) !== '',
        ));
        if ($socials !== []) {
            $organization->sameAs($socials);
        }

        if ($areasServed !== []) {
            $organization->areaServed(array_map(static fn (string $area) => Schema::place()->name($area), $areasServed));
        }

        if ($this->company->showsAddress()) {
            // Each part only when it exists: an address with an empty
            // locality is a worse claim than one with fewer lines.
            $address = Schema::postalAddress()->addressCountry('EG');

            foreach ([
                'streetAddress' => $this->company->address_line,
                'addressLocality' => $this->company->address_city,
                'addressRegion' => $this->company->address_governorate,
            ] as $property => $value) {
                if (is_string($value) && trim($value) !== '') {
                    $address->setProperty($property, trim($value));
                }
            }

            $organization->address($address);
        }

        $hours = $this->openingHours();
        if ($hours !== []) {
            $organization->openingHoursSpecification($hours);
        }

        if ($this->company->logo_path !== null && trim($this->company->logo_path) !== '') {
            $organization->logo(url(trim($this->company->logo_path)));
        }

        return $organization->toArray();
    }

    /**
     * The website itself, which is what lets Google show a sitelinks search
     * box once there is a search page to point at.
     *
     * @return array<string, mixed>
     */
    public function website(string $locale, string $homeUrl): array
    {
        $name = $this->translated($this->company->name, $locale);

        if ($name === null) {
            return [];
        }

        return Schema::webSite()
            ->setProperty('@id', $homeUrl.'#website')
            ->name($name)
            ->url($homeUrl)
            ->inLanguage(Locales::tag($locale))
            ->publisher(self::reference($name))
            ->toArray();
    }

    /**
     * @return list<OpeningHoursSpecification>
     */
    private function openingHours(): array
    {
        $days = [
            'sat' => 'Saturday', 'sun' => 'Sunday', 'mon' => 'Monday',
            'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday',
            'fri' => 'Friday',
        ];

        $out = [];

        foreach ($this->company->openingHours() as $day => $range) {
            if (! isset($days[$day])) {
                continue;
            }

            $out[] = Schema::openingHoursSpecification()
                ->setProperty('dayOfWeek', $days[$day])
                ->setProperty('opens', $range['opens'])
                ->setProperty('closes', $range['closes']);
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $field
     */
    private function translated(array $field, string $locale): ?string
    {
        foreach ([$locale, Locales::DEFAULT] as $try) {
            $value = trim((string) ($field[$try] ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }
}
