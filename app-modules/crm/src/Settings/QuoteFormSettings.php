<?php

declare(strict_types=1);

namespace Finishing\Crm\Settings;

use Finishing\Crm\Support\DraftFiles;
use Spatie\LaravelSettings\Settings;

/**
 * What the quote wizard asks, and what it accepts — editable without a deploy.
 *
 * The options here are the ones whose right answer is commercial rather than
 * technical: which budget bands to show, how soon people can say they want to
 * start, whether to take photographs at all. The company changes its mind
 * about those without needing a developer.
 *
 * Budget bands are integer piasters (CLAUDE.md), stored as a list of
 * `[min, max]` pairs with `max` null for the open-ended top band.
 */
class QuoteFormSettings extends Settings
{
    /** Whether the wizard offers its file-upload step at all. */
    public bool $uploads_enabled;

    /**
     * Largest single file, in kilobytes. Kept well under the host's own
     * `upload_max_filesize` so the app rejects a big file with a readable
     * message instead of PHP dropping the request.
     */
    public int $upload_max_kb;

    /**
     * The extensions a visitor may send. An allow-list, never a deny-list:
     * a deny-list is a promise to have thought of everything.
     *
     * @var array<int, string>
     */
    public array $upload_extensions;

    /**
     * The budget bands, as their lower bounds in piasters, ascending.
     *
     * Only the boundaries are stored, not `[min, max]` pairs. Bands are
     * contiguous by definition, so holding both ends lets a configuration
     * contradict itself — a gap between one band's maximum and the next one's
     * minimum, or an overlap — and nothing would catch it. A list of
     * boundaries cannot express either. The last entry has no successor,
     * which is exactly what "more than" means.
     *
     * @var array<int, int>
     */
    public array $budget_bands;

    /**
     * When the visitor wants to begin, as `key => label` in Arabic.
     *
     * @var array<string, string>
     */
    public array $start_windows;

    /**
     * The same keys, labelled for /en.
     *
     * @var array<string, string>
     */
    public array $start_windows_en;

    /** Whether the email field is required as well as the phone. */
    public bool $require_email;

    /** Whether the wizard insists on a size in m². */
    public bool $require_size;

    /**
     * The version string stored against a visitor's consent, so "they agreed"
     * always records what they agreed to. Bump it whenever the privacy text
     * changes.
     */
    public string $consent_policy_version;

    /**
     * The start-time options in one language.
     *
     * @return array<string, string>
     */
    public function startWindows(string $locale): array
    {
        return $locale === 'en'
            ? array_merge($this->start_windows, array_intersect_key($this->start_windows_en, $this->start_windows))
            : $this->start_windows;
    }

    /** The largest file accepted: ours or the host's limit, whichever is lower. */
    public function uploadLimitKb(): int
    {
        return min($this->upload_max_kb, DraftFiles::serverLimitKb());
    }

    public static function group(): string
    {
        return 'quote_form';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [];
    }
}
