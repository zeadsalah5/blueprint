{{--
    One commitment in the charcoal "what you can expect" band: its number, its
    icon and its line.
--}}
@props([
    'item',
    'number',
])

<li class="why-i">
    <span class="t-caption t-bold why-n">{{ str_pad((string) $number, 2, '0', STR_PAD_LEFT) }}</span>
    <span class="why-n"><x-ui.icon :name="$item->icon ?? 'check'" size="lg" /></span>
    <div>
        <h3 class="t-h4">{{ $item->title }}</h3>
        @if ($item->text)<p class="t-body t-small" style="margin-top: 6px">{{ $item->text }}</p>@endif
    </div>
</li>
