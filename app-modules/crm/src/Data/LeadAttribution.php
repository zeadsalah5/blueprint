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
    /** The session key the first touch is parked under, written once. */
    public const string SESSION_KEY = 'crm.first_touch';

    /**
     * The most recent channel, overwritten whenever a new one appears.
     *
     * Kept apart from the first touch because the two have opposite update
     * rules: the first touch must never change, and the last touch must.
     * Without this the last touch could only ever be read off the request
     * that submitted the form — which carries no campaign — so it would
     * always collapse back to the first touch and tell nobody anything.
     */
    public const string LAST_TOUCH_KEY = 'crm.last_touch';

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
        $referrer = self::clean($request->headers->get('referer'));

        // A request with no session is not an error here: a console command, a
        // queued job and a component under test all have none, and
        // attribution is a best effort rather than a requirement. Throwing
        // would make the lead impossible to create at all.
        $session = $request->hasSession() ? $request->session() : null;

        /** @var array<string, mixed> $parked */
        $parked = (array) ($session?->get(self::SESSION_KEY, []) ?? []);

        // The campaign belongs to the visit, not to whichever request happens
        // to submit the form — a POST to /leads carries no query string at
        // all. So each parameter is read from this request when it has one
        // and from the parked visit when it does not, or the lead would land
        // with the campaign only in its landing URL and nowhere countable.
        /** @var array<string, mixed> $lastParked */
        $lastParked = (array) ($session?->get(self::LAST_TOUCH_KEY, []) ?? []);

        $utm = static fn (string $key): ?string => self::clean($request->query($key))
            ?? self::clean($lastParked[$key] ?? null)
            ?? self::clean($parked[$key] ?? null);

        $utmSource = $utm('utm_source');
        $parkedSource = self::clean($parked['source'] ?? null);

        // Last non-direct. A visitor who arrived from Google, read for a week
        // and then submitted from an internal page has no *new* channel, and
        // null there would read as "we do not know" — when in fact the last
        // channel we can attribute is still Google. Only a genuinely new
        // campaign or external referrer displaces it.
        $lastTouch = self::channelOf($request)
            ?? self::clean($lastParked['source'] ?? null)
            ?? $parkedSource;

        $firstTouch = $parkedSource ?? $lastTouch;

        // On a POST the request's own URL is the endpoint the form submitted
        // to, not a page anybody landed on. Recording `/leads` as the landing
        // page would be worse than recording nothing, so a non-GET falls back
        // to the referrer — the page the form was actually on.
        $ownUrl = $request->isMethod('GET') ? self::clean($request->fullUrl()) : $referrer;

        return new self(
            landingUrl: self::clean($parked['landing_url'] ?? null) ?? $ownUrl,
            referrerUrl: self::clean($parked['referrer'] ?? null) ?? $referrer,
            utmSource: $utmSource,
            utmMedium: $utm('utm_medium'),
            utmCampaign: $utm('utm_campaign'),
            utmTerm: $utm('utm_term'),
            utmContent: $utm('utm_content'),
            gclid: $utm('gclid'),
            locale: app()->getLocale(),
            firstTouchSource: $firstTouch,
            lastTouchSource: $lastTouch,
        );
    }

    /**
     * What to park in the session on a visitor's first page view, so a lead
     * three days later still knows what brought them.
     *
     * The campaign parameters are parked with it, because the form's own POST
     * carries no query string and the lead would otherwise have the campaign
     * in its landing URL but in none of the columns a report groups by.
     *
     * @return array<string, string|null>
     */
    public function forSession(): array
    {
        return [
            'source' => $this->firstTouchSource,
            'landing_url' => $this->landingUrl,
            'referrer' => $this->referrerUrl,
            'utm_source' => $this->utmSource,
            'utm_medium' => $this->utmMedium,
            'utm_campaign' => $this->utmCampaign,
            'utm_term' => $this->utmTerm,
            'utm_content' => $this->utmContent,
            'gclid' => $this->gclid,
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
     * The channel this one request carries, if any: an explicit campaign, or
     * an external referrer. Null means the visitor arrived with nothing new
     * to say about where they came from.
     */
    public static function channelOf(Request $request): ?string
    {
        return self::clean($request->query('utm_source'))
            ?? self::sourceFromReferrer(self::clean($request->headers->get('referer')));
    }

    /**
     * What to park as the most recent channel. Only the campaign, not the
     * landing page: the first touch owns where the visit started.
     *
     * @return array<string, string|null>
     */
    public function forLastTouch(): array
    {
        return [
            'source' => $this->lastTouchSource,
            'utm_source' => $this->utmSource,
            'utm_medium' => $this->utmMedium,
            'utm_campaign' => $this->utmCampaign,
            'utm_term' => $this->utmTerm,
            'utm_content' => $this->utmContent,
            'gclid' => $this->gclid,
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
