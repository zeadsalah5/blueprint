{{--
    The four-up strip under the hero: what the company does, in one line each.
    Content comes from HomepageSettings, so it is editable; the strip
    disappears when the list is empty.
--}}
@props([
    'items' => [],
])

@if ($items !== [])
    <div class="wrap" style="margin-top: 56px">
        <ul class="scope">
            @foreach ($items as $item)
                <li>
                    <span class="chipi chipi-plain"><x-ui.icon :name="$item->icon ?? 'layers'" /></span>
                    <span>
                        <b style="display: block; font-size: 15px">{{ $item->title }}</b>
                        @if ($item->text)<span class="t-small t-muted">{{ $item->text }}</span>@endif
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
