{{--
    A category band's heading: its position in the index, its name, its line
    and how many services it holds.
--}}
@props([
    'group',
    'counter' => null,
])

<div class="col" style="gap: 14px">
    @if ($counter)
        <span class="t-caption t-bold clay-text">{{ $counter }}</span>
    @endif

    <h2 class="t-h2">{{ $group->name }}</h2>

    @if ($group->summary)<p class="t-body">{{ $group->summary }}</p>@endif

    <span class="tag tag-line" style="align-self: flex-start">
        {{ trans_choice('services.svcCount', $group->count(), ['count' => $group->count()]) }}
    </span>
</div>
