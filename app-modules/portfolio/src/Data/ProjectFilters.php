<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Data;

use Illuminate\Http\Request;

/**
 * The projects listing's four filters, read from the query string.
 *
 * The query string is the state: that is what makes a filtered view
 * shareable, what lets the back button work, and what lets the page render
 * fully on the server before any JavaScript runs. The Livewire component
 * that upgrades the bar reads and writes the same four keys.
 *
 * Unknown values are dropped rather than rejected: a visitor editing the URL
 * should see the whole list, not an error page.
 */
final class ProjectFilters
{
    public function __construct(
        public readonly ?string $type = null,
        public readonly ?string $area = null,
        public readonly ?string $level = null,
        public readonly ?string $service = null,
        public readonly int $page = 1,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            type: self::clean($request->query('type')),
            area: self::clean($request->query('loc')),
            level: self::clean($request->query('level')),
            service: self::clean($request->query('service')),
            page: max(1, (int) $request->query('page', 1)),
        );
    }

    public function isFiltered(): bool
    {
        return $this->type !== null
            || $this->area !== null
            || $this->level !== null
            || $this->service !== null;
    }

    /**
     * The applied filters as the chips above the grid show them: the caller
     * supplies the labels, because only it knows the current language.
     *
     * @return array<string, string> key => raw value
     */
    public function applied(): array
    {
        return array_filter([
            'type' => $this->type,
            'loc' => $this->area,
            'level' => $this->level,
            'service' => $this->service,
        ], static fn (?string $value): bool => $value !== null);
    }

    /**
     * The query string without one filter — what a chip's "remove" links to.
     *
     * @return array<string, string>
     */
    public function without(string $key): array
    {
        $params = $this->applied();
        unset($params[$key]);

        return $params;
    }

    private static function clean(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        // Slugs and enum values only: anything else is a typo or a probe.
        if ($value === '' || preg_match('/^[a-z0-9-]{1,64}$/', $value) !== 1) {
            return null;
        }

        return $value;
    }
}
