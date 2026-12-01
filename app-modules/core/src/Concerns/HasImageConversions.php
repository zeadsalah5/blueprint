<?php

declare(strict_types=1);

namespace Finishing\Core\Concerns;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The platform's one image conversion set, declared once.
 *
 * CLAUDE.md: "Images via medialibrary with AVIF/WebP conversions
 * (400/800/1200/1600)". Those eight renditions feed the `srcset` the public
 * site needs to hit its Core Web Vitals targets, so every model that holds a
 * public image uses this rather than inventing its own sizes.
 *
 * The eight are queued. AVIF encoding through GD is slow, and on shared
 * hosting the queue is drained by cron once a minute (ADR 20), so renditions
 * appear shortly after upload instead of blocking the editor's request. The
 * single `thumb` is not queued, so the admin table has something to show
 * immediately.
 *
 * @phpstan-require-implements \Spatie\MediaLibrary\HasMedia
 */
trait HasImageConversions
{
    /** Widths used for srcset, in CSS pixels. */
    public const array IMAGE_WIDTHS = [400, 800, 1200, 1600];

    /** Modern formats only; the original is kept as the fallback. */
    public const array IMAGE_FORMATS = ['webp', 'avif'];

    public function registerMediaConversions(?Media $media = null): void
    {
        // Shown in Filament tables and pickers. Small and immediate.
        $this->addMediaConversion('thumb')
            ->width(160)
            ->height(160)
            ->format('webp')
            ->quality(80)
            ->nonQueued();

        foreach (self::IMAGE_FORMATS as $format) {
            foreach (self::IMAGE_WIDTHS as $width) {
                $this->addMediaConversion("{$format}-{$width}")
                    ->width($width)
                    ->format($format)
                    // AVIF holds up at a lower quality than WebP for the same
                    // perceived result, which is most of why it is worth the
                    // extra encoding time.
                    ->quality($format === 'avif' ? 55 : 78);
            }
        }
    }

    /**
     * Build a srcset string for one format, e.g.
     * "…/webp-400.webp 400w, …/webp-800.webp 800w".
     */
    public function srcset(string $collection = 'default', string $format = 'webp'): string
    {
        $media = $this->getFirstMedia($collection);

        if ($media === null) {
            return '';
        }

        $parts = [];
        foreach (self::IMAGE_WIDTHS as $width) {
            $conversion = "{$format}-{$width}";
            if ($media->hasGeneratedConversion($conversion)) {
                $parts[] = $media->getUrl($conversion)." {$width}w";
            }
        }

        return implode(', ', $parts);
    }
}
