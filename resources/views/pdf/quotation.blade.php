{{-- A quotation on paper. The same rules as pdf/estimate: tables, and colours from BrandPalette. --}}
@php
    use Finishing\Core\Settings\CompanySettings;
    use Finishing\Core\Support\BrandPalette;
    use Finishing\Sales\Support\Amount;
    use Finishing\Sales\Support\Quantity;

    $locale = app()->getLocale();
    $company = app(CompanySettings::class);
    $brand = trim((string) ($company->name[$locale] ?? $company->name['ar'] ?? '')) ?: __('brand');
    $phone = $company->primaryPhone();
    $green = BrandPalette::forest()[600];
    $stone = BrandPalette::stone();
    $start = $locale === 'ar' ? 'right' : 'left';
    $end = $locale === 'ar' ? 'left' : 'right';
    $cell = "padding: 7px 6px; border-bottom: 0.2mm solid {$stone[300]}; text-align: {$start}; vertical-align: top;";
    $date = static fn ($at): string => $at?->timezone('Africa/Cairo')->translatedFormat('j F Y') ?? '—';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><title>{{ $quotation->reference }}</title></head>
<body style="font-family: plexarabic; font-size: 10pt; color: {{ $stone[900] }}; line-height: 1.6">
    <table width="100%" style="border-bottom: 0.6mm solid {{ $green }}">
        <tr>
            <td style="text-align: {{ $start }}; padding-bottom: 10px; font-size: 15pt; font-weight: bold; color: {{ $green }}">{{ $brand }}</td>
            <td style="text-align: {{ $end }}; padding-bottom: 10px; color: {{ $stone[700] }}">
                {{ $quotation->reference }} · {{ __('quotation.version', ['number' => $version->number]) }}<br>
                @if ($version->isSent()){{ __('quotation.pdf.date', ['date' => $date($version->sent_at)]) }}@else{{ __('quotation.pdf.draft') }}@endif
            </td>
        </tr>
    </table>

    <h1 style="font-size: 18pt; margin: 16px 0 2px">{{ __('quotation.pdf.title') }}</h1>
    <p style="margin: 0 0 12px; color: {{ $stone[700] }}">
        {{ $quotation->customer_name }} · <span dir="ltr">{{ $quotation->customer_phone }}</span>
        @if ($version->isSent())<br>{{ __('quotation.validUntil', ['date' => $date($version->expires_at)]) }}@endif
    </p>

    @foreach ($version->sections as $section)
        <table width="100%" style="border-collapse: collapse; margin-bottom: 14px; page-break-inside: avoid">
            <tr style="background-color: {{ $stone[100] }}">
                <td width="44%" style="{{ $cell }} font-weight: bold">{{ $section->name }}</td>
                <td width="14%" style="{{ $cell }} color: {{ $stone[700] }}">{{ __('calc.qty') }}</td>
                <td width="20%" style="{{ $cell }} color: {{ $stone[700] }}">{{ __('calc.unitPrice') }}</td>
                <td width="22%" style="{{ $cell }} color: {{ $stone[700] }}">{{ __('calc.lineTotal') }}</td>
            </tr>
            @foreach ($section->items as $item)
                @php $option = $item->options->firstWhere('ulid', $totals->choices[$item->ulid]); @endphp
                <tr>
                    <td style="{{ $cell }}">{{ $item->name }}@if ($item->level_name) ({{ $item->level_name }})@endif<br><span style="color: {{ $stone[700] }}">{{ $option->name }}</span></td>
                    <td style="{{ $cell }}">{{ Quantity::text($item->quantity_milli) }} {{ $item->unit->publicAbbreviation($locale) }}</td>
                    <td style="{{ $cell }}">{{ Amount::text($option->unit_price) }}</td>
                    <td style="{{ $cell }}">{{ Amount::text($totals->lines[$item->ulid]) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="3" style="{{ $cell }} font-weight: bold">{{ __('quotation.sectionTotal', ['name' => $section->name]) }}</td>
                <td style="{{ $cell }} font-weight: bold">{{ Amount::text($totals->sections[$section->ulid]) }}</td>
            </tr>
        </table>
    @endforeach

    @if ($version->tax_rate > 0)
        <table width="100%" style="border-collapse: collapse">
            <tr><td style="{{ $cell }}">{{ __('quotation.subtotal') }}</td><td style="{{ $cell }} text-align: {{ $end }}">{{ Amount::text($totals->subtotal) }}</td></tr>
            <tr><td style="{{ $cell }}">{{ __('quotation.tax', ['percent' => $version->tax_rate / 100]) }}</td><td style="{{ $cell }} text-align: {{ $end }}">{{ Amount::text($totals->tax) }}</td></tr>
        </table>
    @endif

    <table width="100%" style="margin-top: 10px; background-color: {{ $green }}">
        <tr>
            <td style="padding: 12px; color: {{ $stone[50] }}; text-align: {{ $start }}">{{ __('quotation.total') }}</td>
            <td style="padding: 12px; color: {{ $stone[50] }}; text-align: {{ $end }}; font-size: 14pt; font-weight: bold">{{ Amount::text($totals->total) }}</td>
        </tr>
    </table>

    @if ($version->note)
        <p style="margin: 16px 0 2px; font-weight: bold">{{ __('quotation.notes') }}</p>
        <p style="margin: 0; color: {{ $stone[700] }}">{!! nl2br(e($version->note)) !!}</p>
    @endif
    @if ($phone)
        <p style="color: {{ $stone[700] }}">{{ __('qfPhone') }}: <span dir="ltr">{{ $phone }}</span></p>
    @endif
</body>
</html>
