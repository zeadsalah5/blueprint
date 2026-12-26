<x-layouts.portal :title="__('notify.title')">
    <section class="fa-stack">
        <h1 class="fa-title">{{ __('notify.title') }}</h1>
        @forelse ($page as $item)
            <a @class(['fa-card', 'is-waiting' => $item->read_at === null]) href="{{ $item->url ?? route('filament.portal.projects') }}">
                <strong>{{ $item->title }}</strong>
                <span class="fa-muted">
                    @if ($item->read_at === null){{ __('notify.new') }} · @endif
                    <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->timezone('Africa/Cairo')->locale(app()->getLocale())->translatedFormat('l j F، g:i a') }}</time>
                </span>
            </a>
        @empty
            <p class="fa-empty">{{ __('notify.none') }}</p>
        @endforelse
        @if ($page->hasPages())
            <nav class="fa-pages" aria-label="{{ __('notify.pages') }}">
                @if ($page->previousPageUrl())<a class="fa-link" href="{{ $page->previousPageUrl() }}" rel="prev">{{ __('notify.newer') }}</a>@endif
                @if ($page->nextPageUrl())<a class="fa-link" href="{{ $page->nextPageUrl() }}" rel="next">{{ __('notify.older') }}</a>@endif
            </nav>
        @endif
        <p><a class="fa-link" href="{{ route('filament.portal.notification-settings') }}">{{ __('notify.settings') }}</a></p>
    </section>
</x-layouts.portal>
