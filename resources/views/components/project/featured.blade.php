{{--
    The project the index leads with: one wide image with the card laid over
    its end. Rendered only when an editor has marked a project featured —
    there is no "newest, dressed up as featured".
--}}
@props(['project'])

<a href="{{ $project->url }}" {{ $attributes->class('feat-p') }}>
    <x-ui.figure
        :image="$project->image"
        :variant="$project->placeholder"
        :ratio="2.25"
        :eager="true"
    />

    <div class="feat-c">
        <span class="eyebrow clay-text">{{ __('projects.featK') }}</span>
        <h2 class="t-h2">{{ $project->title }}</h2>
        <p class="ac-meta">
            <span><x-ui.icon name="pin" size="sm" />{{ $project->areaName }}</span>
            <span>{{ $project->typeName }}</span>
            @if ($project->levelName)<span>{{ $project->levelName }}</span>@endif
            @if ($project->areaSqm)<span>{{ __('project.sqm', ['n' => $project->areaSqm]) }}</span>@endif
        </p>
        <span class="lnk" style="align-self: flex-start">
            {{ __('projects.view') }} <x-ui.icon name="arrowL" size="sm" class="ic-flip" />
        </span>
    </div>
</a>
