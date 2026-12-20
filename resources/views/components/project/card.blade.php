{{--
    One project in the grid, on the homepage band, or in a "similar work"
    row. The whole card is the link; the "view project" chip that appears on
    hover is decoration, so it is not a second tab stop.
--}}
@props(['project'])

<a href="{{ $project->url }}" {{ $attributes->class('pgc') }}>
    <x-ui.figure
        :image="$project->image"
        :variant="$project->placeholder"
        :ratio="1.33"
        style="height: 420px"
    >
        <span class="pj-view" aria-hidden="true">
            {{ __('projects.view') }} <x-ui.icon name="arrowL" size="sm" class="ic-flip" />
        </span>
    </x-ui.figure>

    <div class="col" style="gap: 8px">
        <span class="ac-cat">{{ $project->categoryName }}</span>
        <h3 class="t-h4">{{ $project->title }}</h3>
        <p class="ac-meta">
            <span><x-ui.icon name="pin" size="sm" />{{ $project->areaName }}</span>
            <span>{{ $project->typeName }}</span>
            @if ($project->levelName)<span>{{ $project->levelName }}</span>@endif
            @if ($project->areaSqm)<span>{{ __('project.sqm', ['n' => $project->areaSqm]) }}</span>@endif
        </p>
    </div>
</a>
