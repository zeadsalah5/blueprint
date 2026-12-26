{{-- The receipt for one payment, always in Arabic. --}}
@php
    use Finishing\Core\Support\BrandPalette;
    use Finishing\Core\ValueObjects\Money;
    use Finishing\Projects\Support\SpacedNumbers;

    $green = BrandPalette::forest()[600];
    $stone = BrandPalette::stone();
    $cell = "padding: 6px; border-bottom: 0.2mm solid {$stone[300]}; text-align: right; vertical-align: top;";
    $money = fn (int $piasters): string => __('calc.amount', ['amount' => Money::fromPiasters($piasters)->format(withCurrency: false)]);
    $date = fn ($value): string => $value->translatedFormat('j F Y');
    $seller = $payment->request->seller;
@endphp
<!DOCTYPE html>
<html lang="ar">
<head><meta charset="utf-8"><title>{{ $payment->reference }}</title></head>
<body style="font-family: plexarabic; font-size: 10.5pt; color: {{ $stone[900] }}; line-height: 1.7">
    <table width="100%" style="border-bottom: 0.6mm solid {{ $green }}">
        <tr>
            <td style="text-align: right; padding-bottom: 10px; font-size: 15pt; font-weight: bold; color: {{ $green }}">{{ $seller['name'] ?? __('brand') }}</td>
            <td style="text-align: left; padding-bottom: 10px; color: {{ $stone[700] }}">{{ $payment->reference }}<br>{{ $date($payment->created_at->timezone('Africa/Cairo')) }}</td>
        </tr>
    </table>

    <h1 style="font-size: 16pt; margin: 16px 0 4px">{{ __('paper.receipt.title') }}</h1>
    @if ($payment->reversed_at)
        <p style="font-weight: bold">{{ __('paper.receipt.reversed', ['date' => $date($payment->reversed_at->timezone('Africa/Cairo'))]) }}</p>
    @endif

    <p style="margin: 14px 0; font-size: 12pt">{{ __('paper.receipt.body', ['name' => $payment->request->buyer['name'], 'amount' => $money($payment->amount)]) }}</p>

    <table width="100%" style="border-collapse: collapse">
        <tr><td width="40%" style="{{ $cell }}">{{ __('paper.receipt.for') }}</td><td width="60%" style="{{ $cell }}">{{ $payment->request->milestone->name }}</td></tr>
        <tr><td style="{{ $cell }}">{{ __('paper.request.title') }}</td><td style="{{ $cell }}">{{ $payment->request->reference }}</td></tr>
        <tr><td style="{{ $cell }}">{{ __('paper.contract') }}</td><td style="{{ $cell }}">{{ $payment->project->contract_reference }}</td></tr>
        <tr><td style="{{ $cell }}">{{ __('paper.receipt.method') }}</td><td style="{{ $cell }}">{{ __('portal.pay.method.'.$payment->method->value) }}</td></tr>
        <tr><td style="{{ $cell }}">{{ __('paper.receipt.paidOn') }}</td><td style="{{ $cell }}">{{ $date($payment->paid_on) }}</td></tr>
        @if ($payment->bank_reference)
            <tr><td style="{{ $cell }}">{{ __('paper.receipt.bankReference') }}</td><td style="{{ $cell }}">{{ SpacedNumbers::html($payment->bank_reference) }}</td></tr>
        @endif
    </table>

    <h2 style="font-size: 13pt; margin: 18px 0 6px">{{ __('paper.receipt.balance', ['date' => $date(now('Africa/Cairo'))]) }}</h2>
    <table width="100%" style="border-collapse: collapse">
        <tr><td width="40%" style="{{ $cell }}">{{ __('portal.total') }}</td><td width="60%" style="{{ $cell }}">{{ $money($balance->total) }}</td></tr>
        <tr><td style="{{ $cell }}">{{ __('portal.pay.paid') }}</td><td style="{{ $cell }}">{{ $money($balance->paid) }}</td></tr>
        <tr><td style="{{ $cell }} font-weight: bold">{{ __('portal.pay.remaining') }}</td><td style="{{ $cell }} font-weight: bold">{{ $money($balance->remaining()) }}</td></tr>
    </table>
</body>
</html>
