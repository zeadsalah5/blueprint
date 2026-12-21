{{--
    The projects filter bar.

    A real <form method="get">, so it filters with JavaScript off: that is
    what keeps the listing's core content independent of JS, as the SEO rules
    require. The Livewire component wrapping it on the page only replaces the
    round trip with an in-place update and a pushed query string — the markup,
    the names and the resulting URL are identical either way.

    Each select submits on change for a visitor with JS; the "show results"
    button is what submits it without.

    The mobile sheet is a form of its own, not more controls in this one. A
    hidden control is still submitted, so one form holding both would send
    every filter twice — and PHP keeps the last, which is the sheet's empty
    "any" radio. A desktop visitor's chosen filter would be wiped on the way
    out. Two forms, each complete on its own, is what keeps that from
    happening.
--}}
@props(['index', 'filters'])

@php
    $groups = [
        ['key' => 'type',    'label' => __('projects.fType'), 'value' => $filters->type],
        ['key' => 'loc',     'label' => __('projects.fLoc'),  'value' => $filters->area],
        ['key' => 'level',   'label' => __('projects.fLvl'),  'value' => $filters->level],
        ['key' => 'service', 'label' => __('projects.fSvc'),  'value' => $filters->service],
    ];
@endphp

<form method="get" action="{{ lroute('projects.index') }}" data-project-filters {{ $attributes }}>
    <div class="wrap" style="padding-block: 14px">
        <div class="between" style="gap: 16px; flex-wrap: wrap">

            {{-- Desktop: the selects themselves. --}}
            <div class="fbar fbar-d">
                @foreach ($groups as $group)
                    @continue ($index->optionsFor($group['key']) === [])
                    <span class="fsel">
                        <label class="sr" for="f-{{ $group['key'] }}">{{ $group['label'] }}</label>
                        <select
                            id="f-{{ $group['key'] }}"
                            name="{{ $group['key'] }}"
                            @class(['is-on' => $group['value'] !== null])
                        >
                            <option value="">{{ $group['label'] }}</option>
                            @foreach ($index->optionsFor($group['key']) as $value => $label)
                                <option value="{{ $value }}" @selected($group['value'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="ic"><x-ui.icon name="chevD" size="sm" /></span>
                    </span>
                @endforeach

                <noscript>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('projects.apply') }}</button>
                </noscript>
            </div>

            {{-- Mobile: one button that opens the sheet. --}}
            <div class="fbar fbar-m">
                <button type="button" class="btn btn-quiet btn-sm" data-filters-open>
                    <x-ui.icon name="filter" size="sm" />
                    {{ __('projects.filters') }}
                    @if ($filters->isFiltered())
                        <span class="chipi chipi-sm">{{ count($filters->applied()) }}</span>
                    @endif
                </button>
            </div>

            <p class="t-small t-muted" aria-live="polite">
                <span class="t-bold">{{ $index->total }}</span> {{ __('projects.results') }}
            </p>
        </div>

        {{-- Applied filters, each removable on its own. Links, not buttons:
             removing one is a navigation, and it works with JS off. --}}
        @if ($filters->isFiltered())
            <div class="row row-wrap" style="gap: 8px; padding-bottom: 14px">
                @foreach ($filters->applied() as $key => $value)
                    <a class="achip" href="{{ lroute('projects.index') }}{{ $filters->without($key) === [] ? '' : '?'.http_build_query($filters->without($key)) }}">
                        {{ $index->labelFor($key, $value) }}
                        <span class="chipi chipi-round chipi-sm" aria-hidden="true">
                            <x-ui.icon name="x" size="sm" />
                        </span>
                        <span class="sr">{{ __('projects.remove') }}</span>
                    </a>
                @endforeach

                <a class="t-small lnk" href="{{ lroute('projects.index') }}">{{ __('projects.clear') }}</a>
            </div>
        @endif
    </div>
</form>

{{-- The same four filters as a sheet, in a form of its own (see the note at
     the top). Radio inputs rather than selects, because a sheet has the room
     and a tap beats a native picker. Hidden until the script opens it: with
     no JavaScript the desktop bar is what shows, at every width. --}}
<form method="get" action="{{ lroute('projects.index') }}">
    <div class="bsheet" data-filters-sheet hidden role="dialog" aria-modal="true" aria-label="{{ __('projects.filters') }}">
        <div class="bs-h">
            <p class="t-h4">{{ __('projects.filters') }}</p>
            <button type="button" class="cbtn" data-filters-close aria-label="{{ __('closeMenu') }}">
                <x-ui.icon name="x" />
            </button>
        </div>

        <div class="bs-b">
            @foreach ($groups as $group)
                @continue ($index->optionsFor($group['key']) === [])
                <fieldset style="border: 0; padding: 0; margin: 0">
                    <legend class="eyebrow" style="margin-bottom: 10px">{{ $group['label'] }}</legend>
                    <div class="optg">
                        <label @class(['pill', 'is-on' => $group['value'] === null])>
                            <input type="radio" class="sr" name="{{ $group['key'] }}" value="" @checked($group['value'] === null)>
                            {{ __('projects.any') }}
                        </label>
                        @foreach ($index->optionsFor($group['key']) as $value => $label)
                            <label @class(['pill', 'is-on' => $group['value'] === $value])>
                                <input type="radio" class="sr" name="{{ $group['key'] }}" value="{{ $value }}" @checked($group['value'] === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="bs-f">
            <a class="btn btn-quiet" href="{{ lroute('projects.index') }}">{{ __('projects.clear') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('projects.apply') }}</button>
        </div>
    </div>
</form>
