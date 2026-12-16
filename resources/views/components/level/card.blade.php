{{--
    One finishing level.

    The four bars show how the level ranks against the others — a comparison
    the company can make honestly, unlike a price, which depends on area and
    specification and arrives with the pricing module in phase 07 (ADR 11).

    `selectable` turns the card into a button that pre-selects the level on the
    quote form; on the homepage it is a plain article instead, because there is
    nothing on that page to select into.
--}}
@props([
    'level',
    'selectable' => false,
    'dark' => false,
    'selected' => false,
])

@php
    $tag = $selectable ? 'button' : 'article';
@endphp

<{{ $tag }}
    {{ $attributes->class(['lv', 'lv-btn' => $selectable, 'lv-dark' => $dark]) }}
    @if ($selectable)
        type="button"
        aria-pressed="{{ $selected ? 'true' : 'false' }}"
        data-level-pick="{{ $level->slug }}"
        data-level-name="{{ $level->name }}"
    @endif
>
    <x-ui.figure class="ph-flat" variant="{{ 'v'.min(9, $level->rank * 2) }}" :ratio="3" :label="false" style="height: 160px; width: 100%" />

    <div class="lv-b">
        <div class="row" style="justify-content: space-between">
            <span class="row" style="gap: 4px" aria-hidden="true">
                @for ($bar = 1; $bar <= 4; $bar++)
                    <span @class(['lv-bar', 'is-filled' => $bar <= $level->rank])></span>
                @endfor
            </span>

            @if ($selectable)
                <span class="lv-radio" aria-hidden="true">
                    @if ($selected)<span></span>@endif
                </span>
            @elseif ($level->latinName)
                <span class="t-caption t-muted" lang="en" dir="ltr">{{ $level->latinName }}</span>
            @endif
        </div>

        <h3 class="t-h3">{{ $level->name }}</h3>

        @if ($level->summary)<p class="t-body t-small">{{ $level->summary }}</p>@endif

        @if ($level->included !== [])
            <ul class="lv-pts">
                @foreach ($level->included as $line)
                    <li class="row t-small" style="gap: 10px">
                        <span style="color: var(--color-success)"><x-ui.icon name="check" size="sm" /></span>{{ $line }}
                    </li>
                @endforeach
            </ul>
        @endif

        @unless ($selectable)
            <a href="#cta" class="lnk" style="align-self: flex-start; font-size: 14px" data-event="cta_quote">
                {{ __('home.lvlCta') }} <x-ui.icon name="arrowR" size="sm" />
            </a>
        @endunless
    </div>
</{{ $tag }}>
