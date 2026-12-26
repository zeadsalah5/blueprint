{{-- The warranty certificate, always in Arabic. Its QR code opens the public page that says whether it is genuine. --}}
@php
    use Finishing\Aftercare\Enums\WarrantyStatus;
    use Finishing\Core\Support\BrandPalette;
    use Finishing\Projects\Support\SpacedNumbers;

    $green = BrandPalette::forest()[600];
    $stone = BrandPalette::stone();
    $cell = "padding: 7px 6px; border-bottom: 0.2mm solid {$stone[300]}; text-align: right; vertical-align: top;";
    $head = "padding: 7px 6px; background: {$stone[100]}; text-align: right; font-weight: bold;";
    $date = fn ($value): string => $value->translatedFormat('j F Y');
    $isDraft = $warranty->status === WarrantyStatus::Draft;
    $company = $warranty->company['name'] ?? __('brand');
@endphp
<!DOCTYPE html>
<html lang="ar">
<head><meta charset="utf-8"><title>{{ $warranty->reference ?? __('aftercare.paper.draft') }}</title></head>
<body style="font-family: plexarabic; font-size: 10.5pt; color: {{ $stone[900] }}; line-height: 1.7">
    <table width="100%" style="border-bottom: 0.6mm solid {{ $green }}">
        <tr>
            <td style="text-align: right; padding-bottom: 10px; font-size: 15pt; font-weight: bold; color: {{ $green }}">{{ $company }}</td>
            <td style="text-align: left; padding-bottom: 10px; color: {{ $stone[700] }}">{{ $warranty->reference ?? __('aftercare.paper.draft') }}@if ($warranty->issued_at)<br>{{ $date($warranty->issued_at->copy()->timezone('Africa/Cairo')) }}@endif</td>
        </tr>
    </table>

    <h1 style="font-size: 20pt; margin: 18px 0 4px">{{ __('aftercare.paper.title') }}</h1>
    @if ($isDraft)
        <p style="font-weight: bold">{{ __('aftercare.paper.draftNote') }}</p>
    @elseif ($warranty->status === WarrantyStatus::Cancelled)
        <p style="font-weight: bold">{{ __('aftercare.paper.cancelled', ['date' => $date($warranty->cancelled_at->copy()->timezone('Africa/Cairo'))]) }}</p>
    @endif

    @unless ($isDraft)
        <p style="margin: 10px 0 14px; font-size: 12pt">{{ __('aftercare.paper.body', ['company' => $company, 'name' => $warranty->holder['name'] ?? '', 'date' => $date($warranty->starts_on)]) }}</p>
        <table width="100%" style="border-collapse: collapse">
            <tr><td width="35%" style="{{ $cell }}">{{ __('aftercare.paper.project') }}</td><td width="65%" style="{{ $cell }}">{{ $warranty->project_reference }}</td></tr>
            <tr><td style="{{ $cell }}">{{ __('paper.contract') }}</td><td style="{{ $cell }}">{{ $warranty->holder['contract'] ?? '' }}</td></tr>
            @if ($warranty->holder['place'] ?? null)
                <tr><td style="{{ $cell }}">{{ __('aftercare.paper.place') }}</td><td style="{{ $cell }}">{{ $warranty->holder['place'] }}</td></tr>
            @endif
        </table>
    @endunless

    <h2 style="font-size: 13pt; margin: 18px 0 6px">{{ __('aftercare.paper.items') }}</h2>
    <table width="100%" style="border-collapse: collapse">
        <thead><tr>
            <th width="50%" style="{{ $head }}">{{ __('aftercare.paper.item') }}</th>
            <th width="20%" style="{{ $head }}">{{ __('aftercare.paper.length') }}</th>
            <th width="30%" style="{{ $head }}">{{ __('aftercare.paper.lastDay') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($warranty->items as $item)
                <tr>
                    <td style="{{ $cell }}">{{ $item->name }}</td>
                    <td style="{{ $cell }}">{{ trans_choice('aftercare.months', $item->months, ['count' => $item->months]) }}</td>
                    <td style="{{ $cell }}">{{ $item->ends_on ? $date($item->ends_on) : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($warranty->terms)
        <h2 style="font-size: 13pt; margin: 18px 0 6px">{{ __('aftercare.paper.terms') }}</h2>
        <p style="margin: 0">{!! nl2br(e($warranty->terms)) !!}</p>
    @endif

    @if ($qr)
        <table width="100%" style="margin-top: 22px; page-break-inside: avoid">
            <tr>
                <td width="30mm"><img src="{{ $qr }}" style="width: 28mm; height: 28mm" alt=""></td>
                <td style="text-align: right; vertical-align: middle; padding-right: 10px">
                    <strong>{{ __('aftercare.paper.scan') }}</strong><br>{{ __('aftercare.paper.scanNote') }}
                    @if ($warranty->company['phone'] ?? null)<br>{{ __('aftercare.paper.phone') }} {{ SpacedNumbers::html($warranty->company['phone']) }}@endif
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
