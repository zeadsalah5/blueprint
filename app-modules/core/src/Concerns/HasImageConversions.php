<?php

declare(strict_types=1);

namespace Finishing\Core\Concerns;

use Finishing\Core\Contracts\HasPublicImages;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The platform's one image conversion set, declared once.
 *
 * It pulls in `InteractsWithMedia` itself rather than leaving the model to add
 * both: a trait's own method wins over one it inherits from another trait, so
 * overriding `registerMediaConversions()` here is clean, whereas a model using
 * the two traits side by side is a fatal collision. The upshot is that a model
 * that holds images needs one `use` line and `implements HasPublicImages`, and
 * cannot end up with media but no conversions.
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
 * @phpstan-require-implements HasPublicImages
 */
trait HasImageConversions
{
    use InteractsWithMedia;

    /** Widths used for srcset, in CSS pixels. */
    public const array IMAGE_WIDTHS = [400, 800, 1200, 1600];

    /** Modern formats only; the original is kept as the fallback. */
    public const array IMAGE_FORMATS = ['webp', 'avif'];

    public function registerMediaConversions(?Media $media = null): void
    {
        // Shown in Filament tables and pickers. Small and immediate.
        //
        // nonQueued() comes first because the manipulation methods after it
        // (width, format, quality) are proxied to the image driver and return
        // the driver, not the Conversion, so anything Conversion-specific has
        // to be set before them.
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->width(160)
            ->height(160)
            ->format('webp')
            ->quality(80);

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
