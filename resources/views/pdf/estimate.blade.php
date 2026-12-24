{{--
    The estimate as a PDF. Tables and inline colours only: mPDF has no flex,
    no grid and no custom properties. The colours come from BrandPalette, the
    same values the tokens hold.
--}}
@php
    use Finishing\Core\Settings\CompanySettings;
    use Finishing\Core\Support\BrandPalette;
    use Finishing\Pricing\Data\EstimateResult;
    use Finishing\Pricing\Support\PriceText;

    $locale = app()->getLocale();
    $company = app(CompanySettings::class);
    $brand = trim((string) ($company->name[$locale] ?? $company->name['ar'] ?? '')) ?: __('brand');
    $phone = $company->primaryPhone();
    $green = BrandPalette::forest()[600];
    $stone = BrandPalette::stone();
    $start = $locale === 'ar' ? 'right' : 'left';
    $end = $locale === 'ar' ? 'left' : 'right';
    $cell = "padding: 8px 6px; border-bottom: 0.2mm solid {$stone[300]}; text-align: {$start}; vertical-align: top;";
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><title>{{ __('calc.pdf.title') }}</title></head>
<body style="font-family: plexarabic; font-size: 10pt; color: {{ $stone[900] }}; line-height: 1.6">
    <table width="100%" style="border-bottom: 0.6mm solid {{ $green }}">
        <tr>
            <td style="text-align: {{ $start }}; padding-bottom: 10px; font-size: 15pt; font-weight: bold; color: {{ $green }}">{{ $brand }}</td>
            <td style="text-align: {{ $end }}; padding-bottom: 10px; color: {{ $stone[700] }}">
                {{ __('calc.reference', ['reference' => $estimate->lead_reference]) }}<br>
                {{ __('calc.pdf.date', ['date' => $estimate->created_at->timezone('Africa/Cairo')->translatedFormat('j F Y')]) }}
            </td>
        </tr>
    </table>

    <h1 style="font-size: 18pt; margin: 18px 0 4px">{{ __('calc.pdf.title') }}</h1>
    <p style="margin: 0 0 14px; color: {{ $stone[700] }}">{{ __('calc.facts', [
        'type' => $estimate->property_type->publicLabel($locale), 'sqm' => number_format($estimate->size_sqm),
        'rooms' => $estimate->rooms, 'bathrooms' => $estimate->bathrooms,
        'level' => EstimateResult::text($estimate->level_name, $locale),
    ]) }}</p>

    <table width="100%" style="border-collapse: collapse">
        <thead>
            <tr style="background-color: {{ $stone[100] }}">
                @foreach (['item', 'qty', 'unitPrice', 'lineTotal'] as $heading)
                    <th style="{{ $cell }} font-weight: bold">{{ __('calc.'.$heading) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($result->lines as $line)
                <tr>
                    <td width="34%" style="{{ $cell }}">{{ EstimateResult::text($line->name, $locale) }}@if ($line->isOptional) ({{ __('calc.optional') }})@endif</td>
                    <td width="14%" style="{{ $cell }}">{{ $line->quantity() }} {{ $line->unit->publicAbbreviation($locale) }}</td>
                    <td width="24%" style="{{ $cell }}">{{ PriceText::range($line->unitMin, $line->unitMax) }}</td>
                    <td width="28%" style="{{ $cell }}">{{ PriceText::range($line->totalMin, $line->totalMax) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table width="100%" style="margin-top: 16px; background-color: {{ $green }}">
        <tr>
            <td style="padding: 12px; color: {{ $stone[50] }}; text-align: {{ $start }}">{{ __('calc.total') }}</td>
            <td style="padding: 12px; color: {{ $stone[50] }}; text-align: {{ $end }}; font-size: 14pt; font-weight: bold">{{ PriceText::range($result->totalMin, $result->totalMax) }}</td>
        </tr>
    </table>

    <p style="margin-top: 14px; color: {{ $stone[700] }}">{{ __('calc.rangeNote') }}</p>
    @if ($phone)
        <p style="color: {{ $stone[700] }}">{{ __('qfPhone') }}: <span dir="ltr">{{ $phone }}</span></p>
    @endif
</body>
</html>
