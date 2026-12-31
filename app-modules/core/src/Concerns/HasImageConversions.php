<?php

declare(strict_types=1);

namespace Finishing\Core\Concerns;

use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Contracts\HasSeo;
use Spatie\Image\Enums\Fit;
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

    /** The landscape crop a shared link shows. */
    public const string SHARE = 'share';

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
            foreach ($this->imageWidths($media) as $width) {
                $this->addMediaConversion("{$format}-{$width}")
                    ->fit(Fit::Max, $width)
                    ->format($format)
                    // AVIF holds up at a lower quality than WebP for the same
                    // perceived result, which is most of why it is worth the
                    // extra encoding time.
                    ->quality($format === 'avif' ? 55 : 78);
            }
        }

        $shared = $this->shareImageCollection();

        if ($shared !== null) {
            [$width, $height] = $this->shareSize($media);

            // A link preview is a landscape card. JPEG, because not every app
            // that draws one reads WebP.
            $this->addMediaConversion(self::SHARE)
                ->performOnCollections($shared)
                ->fit(Fit::Crop, $width, $height)
                ->format('jpg')
                ->quality(82);
        }
    }

    /** The collection whose image stands for this record when its page is shared, if any. */
    public function shareImageCollection(): ?string
    {
        return $this instanceof HasSeo ? $this->seoImageCollection() : null;
    }

    /** The landscape crop once it exists, the original until then. */
    public function shareImageUrl(): ?string
    {
        $collection = $this->shareImageCollection();
        $media = $collection === null ? null : $this->getFirstMedia($collection);

        return $media?->getFullUrl($media->hasGeneratedConversion(self::SHARE) ? self::SHARE : '');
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
        foreach ($this->imageWidths($media) as $width) {
            $conversion = "{$format}-{$width}";
            if ($media->hasGeneratedConversion($conversion)) {
                $real = min($width, $this->sourceSide($media, 'width') ?? $width);
                $parts[] = $media->getUrl($conversion)." {$real}w";
            }
        }

        return implode(', ', $parts);
    }

    /**
     * The widths worth making for one image: up to the first that holds all of
     * it. Anything wider is the same picture in a bigger file.
     *
     * @return list<int>
     */
    private function imageWidths(?Media $media): array
    {
        $source = $this->sourceSide($media, 'width');
        $widths = [];

        foreach (self::IMAGE_WIDTHS as $width) {
            $widths[] = $width;

            if ($source !== null && $width >= $source) {
                break;
            }
        }

        return $widths;
    }

    /** @return array{int, int} the largest 1200 x 630 shape the image holds, never enlarged */
    private function shareSize(?Media $media): array
    {
        $width = (int) min(
            1200,
            $this->sourceSide($media, 'width') ?? 1200,
            ($this->sourceSide($media, 'height') ?? 630) * 1200 / 630,
        );

        return [$width, (int) round($width * 630 / 1200)];
    }

    /** One side of the original in pixels, noted by `MeasureImage` when it was added. */
    private function sourceSide(?Media $media, string $side): ?int
    {
        $pixels = $media?->getCustomProperty($side);

        return is_int($pixels) && $pixels > 0 ? $pixels : null;
    }
}
