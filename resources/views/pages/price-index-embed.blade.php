{{-- Shown inside other sites. No script and no measurement: their visitors never chose us. --}}
@php use Finishing\Core\Support\Locales; @endphp
<!DOCTYPE html>
<html lang="{{ Locales::tag(app()->getLocale()) }}" dir="{{ Locales::direction(app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('index.hT') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="pidx-embed">
    <p class="t-h4">{{ __('index.hT') }}</p>
    <dl class="psum">
        @foreach ($index->rows as $row)
            @foreach ($row['cells'] as $level => $cell)
                @if ($cell !== null && $cell['from'] === null && $loop->parent->first)
                    <div><dt>{{ $index->levels[$level] }} · {{ $row['name'] ?? __('index.everywhere') }}</dt><dd>{{ $cell['price']->format() }}</dd></div>
                @endif
            @endforeach
        @endforeach
    </dl>
    <p class="t-small t-muted">{{ __('index.month', ['month' => $index->month->translatedFormat('F Y')]) }}</p>
    <p class="t-small"><a href="{{ lroute('price-index') }}" target="_blank" rel="noopener">{{ __('index.source', ['brand' => __('brand')]) }}</a></p>
</body>
</html>
