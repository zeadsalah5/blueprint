<x-layouts.portal :title="__('portal.projects')">
    <section class="fa-stack">
        <h1 class="fa-title">{{ __('portal.projects') }}</h1>
        @forelse ($projects as $project)
            <a class="fa-card" href="{{ route('filament.portal.project', $project->ulid) }}">
                <strong>{{ __('portal.project', ['reference' => $project->reference]) }}</strong>
                <span class="fa-muted">{{ collect([$project->property_type?->publicLabel(), $project->area?->name])->filter()->implode('، ') }}</span>
                <span class="fa-meter"><progress max="100" value="{{ $project->progress() }}"></progress><b>{{ $project->progress() }}%</b></span>
                <span class="fa-muted">{{ __('portal.status.'.$project->status->value) }}</span>
            </a>
        @empty
            <p class="fa-empty">{{ __('portal.none') }}</p>
        @endforelse
    </section>
</x-layouts.portal>
