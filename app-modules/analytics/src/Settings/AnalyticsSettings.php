<?php

declare(strict_types=1);

namespace Finishing\Analytics\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Where the measurement goes, editable without a deploy.
 *
 * The container id is empty until the owner puts theirs in, and **nothing
 * renders while it is** — no snippet, no `dataLayer`, no third-party request.
 * The same rule the sticky contact bar follows: a tag that points nowhere is
 * worse than no tag, because it looks configured.
 *
 * Only a container id lives here, not an API secret. Nothing in this codebase
 * sends events server-side, so there is no credential to keep, and a settings
 * table read by the admin panel is the wrong place for one anyway.
 */
class AnalyticsSettings extends Settings
{
    /** A GTM container, e.g. `GTM-XXXXXXX`. Empty means measurement is off. */
    public ?string $gtm_container_id;

    /**
     * Whether to push `generate_lead` at all.
     *
     * Separate from the container id because the two decisions are separate:
     * a company may want page views counted while it works out what a
     * conversion is worth, and the event carries a lead's service and area.
     */
    public bool $track_conversions;

    public static function group(): string
    {
        return 'analytics';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [];
    }
}
