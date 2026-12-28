{{--
    What stands beside the quote form. The title and the line under it are
    promises, so both come from the homepage settings and an empty one is not
    rendered. The form itself always stays: every quote button points at it.
--}}
@props(['title' => null])

@php
    $homepage = app(\App\Support\SiteChrome::class)->homepage();
    $title ??= $homepage->quoteTitle(app()->getLocale());
    $text = $homepage->quoteText(app()->getLocale());
@endphp

<div style="grid-column: span 5; display: flex; flex-direction: column; gap: 18px">
    <span class="eyebrow">{{ __('ctaQuote') }}</span>
    @if ($title)<h2 class="t-h2">{{ $title }}</h2>@endif
    {{ $slot }}
    @if ($text)<p class="t-lead">{{ $text }}</p>@endif
    <x-site.contact-buttons variant="quiet" />
</div>
