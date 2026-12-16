{{--
    The decorative coverage sketch on the homepage and the areas index.

    Deliberately not a map: the brief forbids a map API on the homepage, and a
    real map would imply pins at real coordinates for areas the company has not
    switched on. This is an abstract grid with a river and a scatter of marks,
    labelled as illustrative and hidden from assistive technology — the actual
    coverage is the list of links beside it.
--}}
@props([
    'variant' => 'home',
])

@if ($variant === 'home')
    <svg viewBox="0 0 400 300" width="100%" height="100%" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
        <g stroke="var(--color-map-grid)" stroke-width="1" fill="none">
            <path d="M0 60h400M0 120h400M0 180h400M0 240h400M80 0v300M160 0v300M240 0v300M320 0v300"></path>
        </g>
        <path d="M150 0 C170 60 140 110 165 160 S150 250 175 300" fill="none"
              stroke="var(--color-forest-200)" stroke-width="12" stroke-linecap="round"></path>
        <g fill="var(--color-brand)">
            <circle cx="190" cy="120" r="6"></circle><circle cx="228" cy="104" r="5"></circle>
            <circle cx="300" cy="150" r="7"></circle><circle cx="276" cy="176" r="5"></circle>
            <circle cx="345" cy="125" r="5"></circle><circle cx="318" cy="92" r="5"></circle>
            <circle cx="356" cy="60" r="5"></circle><circle cx="186" cy="176" r="5"></circle>
            <circle cx="128" cy="150" r="6"></circle><circle cx="66" cy="132" r="6"></circle>
            <circle cx="80" cy="196" r="6"></circle><circle cx="380" cy="210" r="6"></circle>
        </g>
        <circle cx="300" cy="150" r="18" fill="none" stroke="var(--color-clay)" stroke-width="1.5"></circle>
    </svg>
@else
    <svg viewBox="0 0 600 440" width="100%" height="100%" preserveAspectRatio="xMidYMid meet" aria-hidden="true"
         focusable="false" style="position: absolute; inset: 0">
        <g stroke="var(--color-map-grid-soft)" stroke-width="1" fill="none">
            <path d="M0 88h600M0 176h600M0 264h600M0 352h600M120 0v440M240 0v440M360 0v440M480 0v440"></path>
        </g>
        <path d="M232 0 C250 80 214 150 240 220 S222 360 250 440" fill="none"
              stroke="var(--color-forest-200)" stroke-width="16" stroke-linecap="round"></path>
        <path class="zone-fill" d="M40 120 L210 90 L225 300 L60 340 Z"></path>
        <path class="zone-fill" d="M255 110 L380 95 L400 300 L262 320 Z"></path>
        <path class="zone-fill" d="M400 60 L580 70 L575 360 L410 330 Z"></path>
    </svg>
@endif
