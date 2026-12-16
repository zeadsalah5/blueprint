{{--
    The language switch. It points at the same page in the other locale when
    the caller knows that URL, and at that locale's homepage otherwise — never
    at a 404, which is what a blind prefix swap would produce for a record that
    exists in only one language.
--}}
@props([
    'alternates' => [],
    'tone' => 'dark',
])

@php
    use Finishing\Core\Support\Locales;

    $other = Locales::other(app()->getLocale());
    $href = $alternates[$other] ?? lroute('home', [], $other);
@endphp

<a
    href="{{ $href }}"
    class="lang"
    hreflang="{{ Locales::tag($other) }}"
    lang="{{ Locales::tag($other) }}"
    aria-label="{{ __('switchLang') }}"
    @if ($tone === 'light') style="color: var(--color-canvas); border-color: rgb(from var(--color-canvas) r g b / .25)" @endif
    {{ $attributes }}
>
    <x-ui.icon name="globe" size="sm" />
    <span>{{ __('otherLang') }}</span>
</a>
