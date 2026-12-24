{{-- The contract on paper, always in Arabic. The same rules as pdf/quotation. --}}
@php
    use Finishing\Core\Settings\CompanySettings;
    use Finishing\Core\Support\BrandPalette;
    use Finishing\Sales\Support\Amount;
    use Finishing\Sales\Support\Quantity;

    $brand = trim((string) (app(CompanySettings::class)->name['ar'] ?? '')) ?: __('brand');
    $green = BrandPalette::forest()[600];
    $stone = BrandPalette::stone();
    $cell = "padding: 6px; border-bottom: 0.2mm solid {$stone[300]}; text-align: right; vertical-align: top;";
@endphp
<!DOCTYPE html>
<html lang="ar">
<head><meta charset="utf-8"><title>{{ $contract->reference }}</title></head>
<body style="font-family: plexarabic; font-size: 10.5pt; color: {{ $stone[900] }}; line-height: 1.7">
    <table width="100%" style="border-bottom: 0.6mm solid {{ $green }}">
        <tr>
            <td style="text-align: right; padding-bottom: 10px; font-size: 15pt; font-weight: bold; color: {{ $green }}">{{ $brand }}</td>
            <td style="text-align: left; padding-bottom: 10px; color: {{ $stone[700] }}">{{ $contract->reference }}<br>{{ $contract->created_at->timezone('Africa/Cairo')->translatedFormat('j F Y') }}</td>
        </tr>
    </table>

    <div style="margin: 16px 0">{!! nl2br(e($contract->body)) !!}</div>

    <h2 style="font-size: 13pt; margin: 14px 0 6px">{{ __('contract.items') }}</h2>
    <table width="100%" style="border-collapse: collapse; font-size: 9.5pt">
        @foreach ($version->sections as $section)
            <tr style="background-color: {{ $stone[100] }}">
                <td width="54%" style="{{ $cell }} font-weight: bold">{{ $section->name }}</td>
                <td width="18%" style="{{ $cell }}">{{ __('calc.qty') }}</td>
                <td width="28%" style="{{ $cell }} font-weight: bold">{{ Amount::text($totals->sections[$section->ulid]) }}</td>
            </tr>
            @foreach ($section->items as $item)
                <tr>
                    <td style="{{ $cell }}">{{ $item->name }}@if ($item->level_name) ({{ $item->level_name }})@endif — {{ $item->options->firstWhere('ulid', $totals->choices[$item->ulid])->name }}</td>
                    <td style="{{ $cell }}">{{ Quantity::text($item->quantity_milli) }} {{ $item->unit->publicAbbreviation('ar') }}</td>
                    <td style="{{ $cell }}">{{ Amount::text($totals->lines[$item->ulid]) }}</td>
                </tr>
            @endforeach
        @endforeach
        @if ($version->tax_rate > 0)
            <tr><td colspan="2" style="{{ $cell }}">{{ __('quotation.tax', ['percent' => $version->tax_rate / 100]) }}</td><td style="{{ $cell }}">{{ Amount::text($totals->tax) }}</td></tr>
        @endif
        <tr><td colspan="2" style="{{ $cell }} font-weight: bold">{{ __('quotation.total') }}</td><td style="{{ $cell }} font-weight: bold">{{ Amount::text($contract->total) }}</td></tr>
    </table>

    <h2 style="font-size: 13pt; margin: 18px 0 6px">{{ __('contract.payments') }}</h2>
    <table width="100%" style="border-collapse: collapse">
        @foreach ($contract->milestones as $row)
            <tr>
                <td width="54%" style="{{ $cell }}">{{ $row->name }}</td>
                <td width="18%" style="{{ $cell }}">{{ $row->percent / 100 }}%</td>
                <td width="28%" style="{{ $cell }}">{{ Amount::text($row->amount) }}</td>
            </tr>
        @endforeach
    </table>

    @if ($signature)
        <table width="100%" style="margin-top: 14px; border: 0.3mm solid {{ $stone[300] }}; page-break-inside: avoid">
            <tr>
                <td width="55%" style="padding: 14px; text-align: right; vertical-align: top">
                    <strong>{{ __('contract.pdf.signedBy') }}</strong><br>{{ $signature->name }}<br>
                    <span style="color: {{ $stone[700] }}; font-size: 9pt">
                        {{ __('contract.pdf.at', ['time' => $signature->created_at->timezone('Africa/Cairo')->translatedFormat('j F Y — H:i')]) }}<br>
                        {{ __('contract.pdf.code') }}: <span dir="ltr">{{ $signature->email }}</span><br>
                        IP: <span dir="ltr">{{ $signature->ip }}</span>
                    </span>
                </td>
                <td width="45%" style="padding: 14px; text-align: center">@if ($image)<img src="{{ $image }}" width="150">@endif</td>
            </tr>
            <tr>
                <td colspan="2" style="padding: 0 14px 12px; text-align: right; font-size: 7.5pt; color: {{ $stone[700] }}">
                    {{ __('contract.pdf.fingerprint') }}
                    <div dir="ltr" style="text-align: right">{{ $signature->fingerprint }}</div>
                </td>
            </tr>
        </table>
    @else
        <p style="margin-top: 18px; color: {{ $stone[700] }}">{{ __('contract.pdf.unsigned') }}</p>
    @endif
</body>
</html>
