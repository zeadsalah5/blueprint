{{-- A payment request, always in Arabic. It is not a tax invoice, and has to say so. --}}
@php
    use Finishing\Core\Support\BrandPalette;
    use Finishing\Core\ValueObjects\Money;
    use Finishing\Projects\Support\SpacedNumbers;

    $green = BrandPalette::forest()[600];
    $stone = BrandPalette::stone();
    $cell = "padding: 6px; border-bottom: 0.2mm solid {$stone[300]}; text-align: right; vertical-align: top;";
    $money = fn (int $piasters): string => __('calc.amount', ['amount' => Money::fromPiasters($piasters)->format(withCurrency: false)]);
    $date = fn ($value): string => $value->translatedFormat('j F Y');
    $seller = $request->seller;
@endphp
<!DOCTYPE html>
<html lang="ar">
<head><meta charset="utf-8"><title>{{ $request->reference }}</title></head>
<body style="font-family: plexarabic; font-size: 10.5pt; color: {{ $stone[900] }}; line-height: 1.7">
    <table width="100%" style="border-bottom: 0.6mm solid {{ $green }}">
        <tr>
            <td style="text-align: right; padding-bottom: 10px; font-size: 15pt; font-weight: bold; color: {{ $green }}">{{ $seller['name'] ?? __('brand') }}</td>
            <td style="text-align: left; padding-bottom: 10px; color: {{ $stone[700] }}">{{ $request->reference }}<br>{{ $date($request->issued_on) }}</td>
        </tr>
    </table>

    <h1 style="font-size: 16pt; margin: 16px 0 4px">{{ __('paper.request.title') }}</h1>
    @if ($request->cancelled_at)
        <p style="font-weight: bold">{{ __('paper.request.cancelled') }}</p>
    @endif

    <table width="100%" style="margin: 10px 0">
        <tr>
            <td width="50%" style="text-align: right; vertical-align: top">
                <strong>{{ __('paper.from') }}</strong><br>{{ $seller['name'] ?? __('brand') }}
                @isset($seller['address'])<br>{{ $seller['address'] }}@endisset
                @isset($seller['phone'])<br><span dir="ltr">{{ $seller['phone'] }}</span>@endisset
                @isset($seller['tax_number'])<br>{{ __('paper.taxNumber') }}: <span dir="ltr">{{ $seller['tax_number'] }}</span>@endisset
            </td>
            <td width="50%" style="text-align: right; vertical-align: top">
                <strong>{{ __('paper.to') }}</strong><br>{{ $request->buyer['name'] }}<br><span dir="ltr">{{ $request->buyer['phone'] }}</span><br>
                {{ __('paper.contract') }}: {{ $request->project->contract_reference }}
            </td>
        </tr>
    </table>

    <table width="100%" style="border-collapse: collapse">
        @foreach ($request->lines as $line)
            <tr><td width="70%" style="{{ $cell }}">{{ $line->description }}</td><td width="30%" style="{{ $cell }}">{{ $money($line->subtotal) }}</td></tr>
        @endforeach
        @if ($request->tax > 0)
            <tr><td style="{{ $cell }}">{{ __('quotation.tax', ['percent' => $request->tax_rate / 100]) }}</td><td style="{{ $cell }}">{{ $money($request->tax) }}</td></tr>
        @endif
        <tr style="background-color: {{ $stone[100] }}"><td style="{{ $cell }} font-weight: bold">{{ __('paper.request.total') }}</td><td style="{{ $cell }} font-weight: bold">{{ $money($request->total) }}</td></tr>
        @if ($request->cancelled_at === null && $request->paid() > 0)
            <tr><td style="{{ $cell }}">{{ __('paper.request.paid') }}</td><td style="{{ $cell }}">{{ $money($request->paid()) }}</td></tr>
            <tr><td style="{{ $cell }} font-weight: bold">{{ __('paper.request.left') }}</td><td style="{{ $cell }} font-weight: bold">{{ $money($request->outstanding()) }}</td></tr>
        @endif
    </table>

    @if ($request->outstanding() > 0)
        <p style="margin: 14px 0"><strong>{{ __('portal.pay.dueOn', ['date' => $date($request->due_on)]) }}</strong></p>
        @if ($ways || $instructions)
            <h2 style="font-size: 13pt; margin: 14px 0 6px">{{ __('portal.pay.how') }}</h2>
            <table width="100%" style="border-collapse: collapse">
                @foreach ($ways as $key => $value)
                    <tr><td width="35%" style="{{ $cell }}">{{ __('portal.pay.way.'.$key) }}</td><td width="65%" style="{{ $cell }}"><strong>{{ SpacedNumbers::html($value) }}</strong></td></tr>
                @endforeach
            </table>
            @if ($instructions)<p>{!! nl2br((string) SpacedNumbers::html($instructions)) !!}</p>@endif
        @endif
    @endif

    <p style="margin-top: 20px; font-size: 9pt; color: {{ $stone[700] }}">{{ __('paper.request.notInvoice') }}</p>
</body>
</html>
