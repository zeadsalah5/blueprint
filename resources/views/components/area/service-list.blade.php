{{--
    The services offered in one area.

    Switched-on services come first, then the rest flagged "حسب الطلب" — which
    is true rather than padding: the company will quote them there, it has just
    not published a local page for them. A service with its own service x area
    landing page is flagged too and will link to it once phase 04 creates them.
--}}
@props([
    'services' => [],
])

@if ($services !== [])
    <div class="g g2" style="gap: 0 48px; border-top: 1px solid var(--color-border)">
        @foreach ($services as $service)
            <x-service.row :service="$service" :icon="true" />
        @endforeach
    </div>
@endif
