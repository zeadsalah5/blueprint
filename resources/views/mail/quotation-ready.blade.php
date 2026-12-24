<x-mail::message>
{{ __('calc.mail.hello', ['name' => $quotation->customer_name]) }}

{{ __('quotation.mail.body', ['reference' => $quotation->reference]) }}

<x-mail::button :url="$url">
{{ __('quotation.mail.open') }}
</x-mail::button>

{{ __('quotation.validUntil', ['date' => $version->expires_at?->timezone('Africa/Cairo')->translatedFormat('j F Y')]) }}

{{ __('quotation.mail.private') }}
</x-mail::message>
