{{--
    The FAQ list, built from <details>: open and close works with no
    JavaScript, which matters because the answers are indexable content and
    must not depend on a script to exist (SEO rule).
--}}
@props([
    'items' => [],
])

@if ($items !== [])
    <div {{ $attributes->class('faq') }}>
        @foreach ($items as $item)
            <details>
                <summary>
                    {{ $item->question }}
                    <span class="pm" aria-hidden="true"><x-ui.icon name="plus" size="sm" /></span>
                </summary>
                <p class="t-body ans">{{ $item->answer }}</p>
            </details>
        @endforeach
    </div>
@endif
