{{--
    One category band on the services index.

    The design gives the five bands five different compositions — a staggered
    pair, a row list, a three-up grid, a dark four-up, and a split with tiles —
    rather than five identical grids. `layout` selects one by the band's
    position, cycling if the company ever has more than five categories, so a
    sixth category still lands in an approved composition instead of an
    invented one.
--}}
@props([
    'group',
    'images' => null,
    'position' => 1,
    'total' => 1,
])

@php
    $layouts = ['stagger', 'rows', 'grid', 'dark', 'split'];
    $layout = $layouts[($position - 1) % count($layouts)];
    $counter = str_pad((string) $position, 2, '0', STR_PAD_LEFT).' / '.str_pad((string) $total, 2, '0', STR_PAD_LEFT);

    // Three services in a two- or four-column band leave one card alone, or a
    // hole beside it, so the band takes three columns instead.
    $isTrio = count($group->services) === 3;

    $background = match ($layout) {
        'rows' => ' bg-white',
        'dark' => ' bg-dark',
        'split' => ' bg-sand',
        default => '',
    };
@endphp

<section class="sec-m anchor{{ $background }}" id="group-{{ $group->slug }}"
         @if ($layout === 'stagger') style="border-top: 1px solid var(--color-border)" @endif>

    @if ($layout === 'rows')
        <div class="wrap g g12 t-stack" style="gap: 48px; align-items: start">
            <div style="grid-column: span 7">
                <x-service.category-heading :group="$group" :counter="$counter" />

                <div style="margin-top: 28px; border-top: 1px solid var(--color-border)">
                    @foreach ($group->services as $service)
                        <x-service.row :service="$service" />
                    @endforeach
                </div>
            </div>

            <div class="hide-m stick-col" style="grid-column: 9 / span 4; top: 160px">
                <x-ui.figure brand="forest" :image="$images?->servicesRows" :ratio="0.61" width="381" style="height: 620px; border-radius: var(--radius-2xl)" />
            </div>
        </div>

    @elseif ($layout === 'grid')
        <div class="wrap">
            <div class="g g12 t-stack" style="gap: 40px; margin-bottom: 40px">
                <div style="grid-column: span 6">
                    <x-service.category-heading :group="$group" :counter="$counter" />
                </div>
            </div>
            <div class="g g3" style="gap: 40px 24px; align-items: start">
                @foreach ($group->services as $service)
                    <x-service.plain-card :service="$service" :ratio="$loop->index % 2 === 0 ? 1.2 : 1.5" />
                @endforeach
            </div>
        </div>

    @elseif ($layout === 'dark')
        <div class="wrap">
            <div class="g g12 t-stack" style="gap: 40px; margin-bottom: 40px">
                <div style="grid-column: span 6">
                    <x-service.category-heading :group="$group" :counter="$counter" />
                </div>
            </div>
            <div class="g {{ $isTrio ? 'g3' : 'g4' }}" style="gap: 24px">
                @foreach ($group->services as $service)
                    <x-service.plain-card :service="$service" :ratio="$isTrio ? 1 : 0.8" tone="dark" :arrow="false" />
                @endforeach
            </div>
        </div>

    @elseif ($layout === 'split')
        <div class="wrap g g12 t-stack" style="gap: 40px; align-items: center">
            <div style="grid-column: span 5; display: flex; flex-direction: column; gap: 28px">
                <x-service.category-heading :group="$group" :counter="$counter" />
                <x-ui.figure brand="sand" :image="$images?->servicesSplit" :ratio="1.64" width="493" style="height: 300px" />
            </div>
            <div class="g g2 g-fill" style="grid-column: 7 / span 6; gap: 16px">
                @foreach ($group->services as $service)
                    <x-service.tile :service="$service" style="min-height: 220px" />
                @endforeach
            </div>
        </div>

    @else
        <div class="wrap g g12 t-stack" style="gap: 40px">
            <div style="grid-column: span 4">
                <x-service.category-heading :group="$group" :counter="$counter" />
            </div>
            <div class="g {{ $isTrio ? 'g3' : 'g2' }}" style="grid-column: 5 / span 8; gap: 40px 24px">
                @foreach ($group->services as $service)
                    <x-service.plain-card
                        :service="$service"
                        :ratio="$loop->index % 2 === 0 ? 1.1 : 1.4"
                        :arrow="false"
                        :style="$loop->index % 2 === 1 ? 'margin-top: 48px' : ''"
                    />
                @endforeach
            </div>
        </div>
    @endif
</section>
