{{-- The words come from an editor and carry what people typed, so they are escaped and never read as Markdown. --}}
@php
    use Finishing\Core\Support\Locales;

    // On each paragraph: mail programs drop what a page would inherit, and the theme says left.
    $way = Locales::direction(app()->getLocale());
    $side = 'dir="'.$way.'" style="text-align: '.($way === 'rtl' ? 'right' : 'left').'"';
    $paragraphs = static fn (string $text): string => collect(preg_split('/\R{2,}/u', trim($text)) ?: [])
        ->map(static fn (string $part): string => '<p '.$side.'>'.preg_replace('/\R/u', '<br>', e($part)).'</p>')->implode("\n\n");
@endphp
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="lroute('home')">{{ __('brand') }}</x-mail::header>
</x-slot:header>

{!! $paragraphs($body) !!}

@if ($url && $button)
<x-mail::button :url="$url">
{{ $button }}
</x-mail::button>
@endif

@if ($note)
{!! $paragraphs($note) !!}
@endif

@if ($stop)
<p {!! $side !!}><a href="{{ $stop }}">{{ __('notify.stop.link') }}</a></p>
@endif

<x-slot:footer>
<x-mail::footer>© {{ date('Y') }} {{ __('brand') }}</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
