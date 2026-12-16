{{--
    A public image, or the design's placeholder frame when there is none.

    Real images carry both srcsets from `HasImageConversions`, so a phone
    downloads the 400px AVIF and a desktop the 1600px one. `width` and `height`
    are always emitted: the frame's own aspect ratio, which is what keeps CLS
    at zero before the bytes arrive.

    The hero image is the only one that is eager with fetchpriority="high";
    everything else is lazy, which is the whole of the image half of the Core
    Web Vitals budget.
--}}
@props([
    'image' => null,
    'variant' => 'v1',
    'ratio' => 1.5,
    'eager' => false,
    'label' => null,
    'badge' => null,
])

@php
    $width = 1600;
    $height = (int) round($width / max($ratio, 0.1));
    $hasImage = $image !== null && ! $image->missing();

    // The frame carries its own aspect ratio, so it reserves exactly the right
    // box before any bytes arrive — that is the whole of this page's CLS
    // budget. A caller that sets an explicit height still wins, because a
    // declared height beats a ratio-derived one.
    $style = trim(rtrim(trim((string) $attributes->get('style')), ';').'; --ph-ratio: '.$ratio.';', '; ');
@endphp

<div {{ $attributes->except('style')->class(['ph', $variant => ! $hasImage]) }} style="{{ $style }}">
    @if ($hasImage)
        <picture>
            @if ($image->avif)
                <source type="image/avif" srcset="{{ $image->avif }}" sizes="(max-width: 760px) 100vw, 50vw">
            @endif
            @if ($image->webp)
                <source type="image/webp" srcset="{{ $image->webp }}" sizes="(max-width: 760px) 100vw, 50vw">
            @endif
            <img
                src="{{ $image->url }}"
                alt="{{ $image->alt ?? '' }}"
                width="{{ $width }}"
                height="{{ $height }}"
                @class(['ph-in'])
                @if ($eager)
                    fetchpriority="high" loading="eager" decoding="async"
                @else
                    loading="lazy" decoding="async"
                @endif
            >
        </picture>
    @else
        <div class="ph-in"></div>
        @if ($label !== false)
            <span class="ph-tag">
                <x-ui.icon name="image" size="sm" />
                {{ $label ?? __('phLabel') }}
            </span>
        @endif
    @endif

    @if ($badge)
        <span class="ph-badge">{{ $badge }}</span>
    @endif

    {{ $slot }}
</div>
