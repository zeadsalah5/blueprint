{{--
    The "find your area" box.

    The whole index ships with the page — twenty-two names — and the filter runs
    in the browser. No endpoint, no request per keystroke, and it still works
    as a plain list of links if the script never loads, which matters because
    these are the links to the area pages.
--}}
@props([
    'index' => [],
])

<div class="srch fld" data-area-search>
    <label class="lbl" for="area-q">{{ __('areas.srchL') }}</label>

    <div style="position: relative">
        <span class="si"><x-ui.icon name="search" /></span>
        <input
            id="area-q"
            class="inp"
            type="search"
            placeholder="{{ __('areas.srchP') }}"
            autocomplete="off"
            role="combobox"
            aria-expanded="false"
            aria-controls="area-results"
            data-area-search-input
        >

        <div class="srch-r" id="area-results" role="listbox" hidden data-area-search-results>
            @foreach ($index as $row)
                <a href="{{ lroute('areas.show', $row['slug']) }}" role="option" data-area-name="{{ $row['name'] }}">
                    <span class="row" style="gap: 10px">
                        <x-ui.icon name="pin" size="sm" />
                        <b>{{ $row['name'] }}</b>
                    </span>
                    <span class="t-caption t-muted">{{ $row['region'] }}</span>
                </a>
            @endforeach

            <div class="col" style="padding: 14px" hidden data-area-search-empty>
                <span class="t-small">{{ __('areas.srchNo') }}</span>
                <x-site.contact-buttons variant="quiet" size="sm" />
            </div>
        </div>
    </div>
</div>
