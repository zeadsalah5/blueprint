{{--
    What the page is likely to look like in a result.

    Shown because the numbers alone do not land: "62 characters" means little,
    while seeing the title cut off mid-word means everything. The widths are
    Google's own on a desktop result — 600px for the line, with the overflow
    clipped the way a real SERP clips it.

    An approximation, and labelled as one: Google rewrites titles often, and
    the real cut-off is measured in pixels per glyph rather than characters.
--}}
@php
    $url = $url ?? config('app.url');
    $title = trim((string) $title);
    $description = trim((string) $description);
@endphp

<div style="max-width: 600px; font-family: Arial, sans-serif; background: #fff; border: 1px solid #dfdfdf; border-radius: 8px; padding: 16px;" dir="ltr">
    <div style="color: #202124; font-size: 12px; line-height: 1.4; direction: ltr; text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
        {{ $url }}
    </div>

    <div style="color: #1a0dab; font-size: 20px; line-height: 1.3; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" dir="auto">
        {{ $title !== '' ? $title : __('seo.preview.noTitle') }}
    </div>

    <div style="color: #4d5156; font-size: 14px; line-height: 1.58; margin-top: 4px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" dir="auto">
        {{ $description !== '' ? $description : __('seo.preview.noDescription') }}
    </div>
</div>

<p style="font-size: 12px; color: #6b7280; margin-top: 8px;" dir="auto">{{ __('seo.preview.note') }}</p>
