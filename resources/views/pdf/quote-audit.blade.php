{{--
    One cost audit as a PDF, with every hidden item open. Tables and inline
    colours only: mPDF has no flex, no grid and no custom properties.
--}}
@php
    use Finishing\Core\Settings\CompanySettings;
    use Finishing\Core\Support\BrandPalette;
    use Finishing\Pricing\Support\PriceText;

    $locale = app()->getLocale();
    $company = app(CompanySettings::class);
    $brand = trim((string) ($company->name[$locale] ?? $company->name['ar'] ?? '')) ?: __('brand');
    $phone = $company->primaryPhone();
    $green = BrandPalette::forest()[600];
    $stone = BrandPalette::stone();
    $start = $locale === 'ar' ? 'right' : 'left';
    $end = $locale === 'ar' ? 'left' : 'right';
    $cell = "padding: 4px 6px; border-bottom: 0.2mm solid {$stone[300]}; text-align: {$start}; vertical-align: top;";
    $egp = static fn (int $piasters): string => PriceText::range($piasters, $piasters);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><title>{{ __('auditor.pdf.title') }}</title></head>
<body style="font-family: plexarabic; font-size: 9.5pt; color: {{ $stone[900] }}; line-height: 1.5">
    <table width="100%" style="border-bottom: 0.6mm solid {{ $green }}">
        <tr>
            <td style="text-align: {{ $start }}; padding-bottom: 10px; font-size: 15pt; font-weight: bold; color: {{ $green }}">{{ $brand }}</td>
            <td style="text-align: {{ $end }}; padding-bottom: 10px; color: {{ $stone[700] }}">
                {{ __('auditor.pdf.code', ['code' => $audit->audit_code]) }}<br>
                {{ __('calc.pdf.date', ['date' => $audit->created_at->timezone('Africa/Cairo')->translatedFormat('j F Y')]) }}
            </td>
        </tr>
    </table>

    <h1 style="font-size: 18pt; margin: 16px 0 4px">{{ __('auditor.pdf.title') }}</h1>
    @if ($customerName)
        <p style="margin: 0 0 4px; font-weight: bold">{{ __('auditor.pdf.for', ['name' => $customerName]) }}</p>
    @endif
    <p style="margin: 0 0 12px; color: {{ $stone[700] }}">{{ __('auditor.facts', [
        'area' => $audit->area, 'state' => $audit->unit_state->label(), 'tier' => $audit->tier->label(),
        'rooms' => $audit->rooms, 'bathrooms' => $audit->bathrooms, 'code' => $audit->audit_code,
    ]) }}</p>

    @foreach ([
        ['auditor.baseT', $result->base, 'auditor.direct', $result->direct],
        ['auditor.pdf.hiddenT', $result->hidden, 'auditor.pdf.hiddenSum', $result->hiddenTotal],
    ] as [$heading, $items, $sumLabel, $sum])
        <h2 style="font-size: 12pt; margin: 10px 0 2px; color: {{ $green }}">{{ __($heading) }}</h2>
        <table width="100%" style="border-collapse: collapse">
            @foreach ($items as $item)
                <tr><td width="56%" style="{{ $cell }}">{{ __('auditor.item.'.$item['key']) }}</td><td width="16%" style="{{ $cell }}">{{ $audit->quantity($item['key']) }}</td><td width="28%" style="{{ $cell }}">{{ $egp($item['amount']) }}</td></tr>
            @endforeach
            <tr style="background-color: {{ $stone[100] }}"><td colspan="2" style="{{ $cell }} font-weight: bold">{{ __($sumLabel) }}</td><td style="{{ $cell }} font-weight: bold">{{ $egp($sum) }}</td></tr>
        </table>
    @endforeach

    <h2 style="font-size: 12pt; margin: 10px 0 2px; color: {{ $green }}">{{ __('auditor.pdf.compare') }}</h2>
    <table width="100%" style="border-collapse: collapse">
        @foreach ([
            ['auditor.costPlusT', $result->supervisionRate, $result->costPlusMin, $result->costPlusMax, $result->trueCostPlus],
            ['auditor.packageT', $result->packageRate, $result->packageMin, $result->packageMax, $result->truePackage],
        ] as [$title, $rate, $min, $max, $true])
            <tr>
                <td width="40%" style="{{ $cell }} font-weight: bold">{{ __($title, ['percent' => (string) ($rate / 100)]) }}</td>
                <td width="32%" style="{{ $cell }}">{{ PriceText::range($min, $max) }}</td>
                <td width="28%" style="{{ $cell }}">{{ __('auditor.pdf.withHidden') }}:<br>{{ $egp($true) }}</td>
            </tr>
        @endforeach
    </table>

    @if ($result->risk && $audit->competitor_quote !== null)
        <p style="margin: 14px 0 0; font-weight: bold">{{ __('auditor.pdf.quote', ['amount' => $egp($audit->competitor_quote)]) }}</p>
        <p style="margin: 2px 0 0">{{ $result->risk->message() }}</p>
    @endif

    <p style="margin-top: 14px; color: {{ $stone[700] }}">{{ __('calc.rangeNote') }}</p>
    @if ($phone)
        <p style="color: {{ $stone[700] }}">{{ __('qfPhone') }}: <span dir="ltr">{{ $phone }}</span></p>
    @endif
</body>
</html>
