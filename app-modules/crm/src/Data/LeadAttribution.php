<?php

declare(strict_types=1);

namespace Finishing\Crm\Data;

use Illuminate\Http\Request;
use Spatie\LaravelData\Data;

/**
 * How a visitor got here.
 *
 * Read from the request and the session, never from the form — a field a
 * visitor can edit is not attribution. The session is what makes first touch
 * possible at all: the campaign that brought someone is recorded on their
 * first page view, days before they fill anything in.
 *
 * Kept separate from `LeadSubmission` because the two have different
 * trust levels and different lifetimes. The submission is what the person
 * said; this is what we observed.
 */
class LeadAttribution extends Data
{
    /** The session key the first touch is parked under. */
    public const string SESSION_KEY = 'crm.first_touch';

    public function __construct(
        public ?string $landingUrl = null,
        public ?string $referrerUrl = null,
        public ?string $utmSource = null,
        public ?string $utmMedium = null,
        public ?string $utmCampaign = null,
        public ?string $utmTerm = null,
        public ?string $utmContent = null,
        public ?string $gclid = null,
        public ?string $locale = null,
        public ?string $firstTouchSource = null,
        public ?string $lastTouchSource = null,
    ) {}

    /**
     * Everything this request can tell us, with the first touch taken from
     * the session when one was parked there earlier.
     */
    public static function fromRequest(Request $request): self
    {
        $utmSource = self::clean($request->query('utm_source'));
        $referrer = self::clean($request->headers->get('referer'));

        $lastTouch = $utmSource ?? self::sourceFromReferrer($referrer);

        /** @var array<string, mixed> $parked */
        $parked = (array) $request->session()->get(self::SESSION_KEY, []);
        $firstTouch = self::clean($parked['source'] ?? null) ?? $lastTouch;

        return new self(
            landingUrl: self::clean($parked['landing_url'] ?? null) ?? self::clean($request->fullUrl()),
            referrerUrl: self::clean($parked['referrer'] ?? null) ?? $referrer,
            utmSource: $utmSource,
            utmMedium: self::clean($request->query('utm_medium')),
            utmCampaign: self::clean($request->query('utm_campaign')),
            utmTerm: self::clean($request->query('utm_term')),
            utmContent: self::clean($request->query('utm_content')),
            gclid: self::clean($request->query('gclid')),
            locale: app()->getLocale(),
            firstTouchSource: $firstTouch,
            lastTouchSource: $lastTouch,
        );
    }

    /**
     * What to park in the session on a visitor's first page view, so a lead
     * three days later still knows what brought them.
     *
     * @return array<string, string|null>
     */
    public function forSession(): array
    {
        return [
            'source' => $this->firstTouchSource,
            'landing_url' => $this->landingUrl,
            'referrer' => $this->referrerUrl,
        ];
    }

    /**
     * The columns on `leads`, ready to merge into a create.
     *
     * @return array<string, string|null>
     */
    public function toColumns(): array
    {
        return [
            'landing_url' => $this->landingUrl,
            'referrer_url' => $this->referrerUrl,
            'utm_source' => $this->utmSource,
            'utm_medium' => $this->utmMedium,
            'utm_campaign' => $this->utmCampaign,
            'utm_term' => $this->utmTerm,
            'utm_content' => $this->utmContent,
            'gclid' => $this->gclid,
            'locale' => $this->locale,
            'first_touch_source' => $this->firstTouchSource,
            'last_touch_source' => $this->lastTouchSource,
        ];
    }

    /**
     * A coarse channel name from a referrer, for visitors who arrive with no
     * UTM parameters at all — which is most organic traffic.
     *
     * Deliberately coarse. Guessing a campaign from a URL would be inventing
     * data; naming the host it came from is just reading it.
     */
    private static function sourceFromReferrer(?string $referrer): ?string
    {
        if ($referrer === null) {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./', '', $host) ?? $host);

        // Our own pages are not a source: an internal link did not win us the
        // visitor, whatever brought them to the first page did.
        if ($host === strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST))) {
            return null;
        }

        return $host;
    }

    /** Trimmed, length-capped, or null. */
    private static function clean(mixed $value, int $max = 500): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
