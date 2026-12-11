<?php

declare(strict_types=1);

namespace Finishing\Core\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Everything about the company that appears on the public site.
 *
 * None of it is hard-coded in a Blade template: the acceptance criterion for
 * this phase is that the owner can change any of it from /admin without a
 * deploy.
 *
 * Shape note: spatie/laravel-settings resolves `@var` docblocks and rejects
 * any type whose leaves are not primitives, so every property here is a
 * scalar, or a map of scalars. That constraint pushed the design somewhere
 * better anyway — stat labels are UI strings and now live in lang/ar.json and
 * lang/en.json where CLAUDE.md says they belong, leaving only the numbers here.
 */
class CompanySettings extends Settings
{
    /**
     * The week in the order it is displayed, Saturday first as in Egypt.
     *
     * Display order must never come from the stored JSON. MySQL 8 keeps JSON
     * in a binary form that reorders object keys, while MariaDB stores the
     * text as written and preserves them - so reading the order back from the
     * database would have shown the days in one order locally and another in
     * production. CI caught exactly that.
     *
     * @var list<string>
     */
    public const array DAY_KEYS = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];

    /**
     * The stats in the order the hero strip shows them, for the same reason.
     *
     * @var list<string>
     */
    public const array STAT_KEYS = [
        'projects_completed',
        'years_experience',
        'areas_covered',
        'team_size',
    ];

    /** @var array<string, string> keyed by locale: ar, en */
    public array $name;

    /** @var array<string, string> the longer legal entity name, if different */
    public array $legal_name;

    /** @var array<string, string> */
    public array $tagline;

    /** @var array<string, string> */
    public array $intro;

    /** @var array<int, string> local Egyptian format; the first is primary */
    public array $phones;

    public ?string $whatsapp;

    /** @var array<int, string> */
    public array $emails;

    /**
     * Keyed by platform slug: facebook, instagram, tiktok, youtube, linkedin.
     * Only entries with a value are rendered.
     *
     * @var array<string, string>
     */
    public array $socials;

    public ?string $logo_path;

    /**
     * Keyed by day code (sat..fri), value "HH:MM-HH:MM".
     *
     * A day with no entry is closed, or not decided yet — the public site
     * treats both the same way and simply shows nothing. There are no nulls
     * because the settings package cannot type a nullable value inside an
     * array, and absence says the same thing more plainly.
     *
     * @var array<string, string>
     */
    public array $working_hours;

    /**
     * Address parts, each null until known. Split into scalars rather than one
     * nested array so schema.org can map them directly and so the settings
     * resolver can type them.
     */
    public ?string $address_line;

    public ?string $address_district;

    public ?string $address_city;

    public ?string $address_governorate;

    /**
     * True when the company serves an area but has no premises customers may
     * visit. Google calls this a Service Area Business and requires the
     * address hidden, so this gates the whole address block.
     */
    public bool $is_service_area_business;

    /**
     * Keyed by stat key: projects_completed, years_experience, areas_covered,
     * team_size.
     *
     * A stat the owner has not verified simply has no entry. That is the
     * brand rule — "a stat with no value is hidden, never faked" — expressed
     * in the data rather than enforced by a view. Labels are translation keys
     * in lang/*.json, not data.
     *
     * @var array<string, int>
     */
    public array $verified_stats;

    public static function group(): string
    {
        return 'company';
    }

    /**
     * Nothing here is secret; all of it is printed on the public site.
     *
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [];
    }

    public function primaryPhone(): ?string
    {
        return $this->phones[0] ?? null;
    }

    /**
     * The stats that may be shown. Absence is the only "unset" state, so this
     * is the raw map minus anything an editor zeroed out by mistake.
     *
     * @return array<string, int>
     */
    public function publishedStats(): array
    {
        $out = [];

        foreach (self::STAT_KEYS as $key) {
            $value = $this->verified_stats[$key] ?? null;

            if (is_int($value) && $value > 0) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /**
     * Whether a postal address may appear in the footer and in schema.
     */
    public function showsAddress(): bool
    {
        return ! $this->is_service_area_business && $this->address_line !== null;
    }

    /**
     * Opening hours split into opens/closes for schema.org, skipping days that
     * are closed or not yet filled in.
     *
     * @return array<string, array{opens: string, closes: string}>
     */
    public function openingHours(): array
    {
        $out = [];

        foreach (self::DAY_KEYS as $day) {
            $range = $this->working_hours[$day] ?? null;

            if (! is_string($range) || ! str_contains($range, '-')) {
                continue;
            }

            [$opens, $closes] = explode('-', $range, 2);
            $opens = trim($opens);
            $closes = trim($closes);

            if ($opens !== '' && $closes !== '') {
                $out[$day] = ['opens' => $opens, 'closes' => $closes];
            }
        }

        return $out;
    }
}
