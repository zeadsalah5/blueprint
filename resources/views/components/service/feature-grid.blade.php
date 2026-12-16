{{--
    The "what's included" grid on a service page.

    Built from the service's own feature rows, each with its icon, so the grid
    describes one service rather than repeating a generic list. The optional
    flag is the editor's: an item marked optional says so instead of being
    quietly included in the quote.
--}}
@props([
    'features' => [],
])

@if ($features !== [])
    <div class="g g3 inc-grid" style="gap: 0">
        @foreach ($features as $feature)
            <div class="inc-t">
                <div class="row" style="justify-content: space-between">
                    <span class="chipi"><x-ui.icon :name="$feature->icon ?? 'check'" /></span>
                    <span class="t-caption t-bold t-muted">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                <h3 class="t-h4">{{ $feature->title }}</h3>
                @if ($feature->text)<p class="t-body t-small">{{ $feature->text }}</p>@endif
            </div>
        @endforeach
    </div>
@endif
