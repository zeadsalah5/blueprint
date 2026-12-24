<x-mail::message>
{{ __('calc.mail.hello', ['name' => $contract->customer_name]) }}

{{ __('contract.mail.codeBody', ['reference' => $contract->reference]) }}

<x-mail::panel>
<strong style="font-size: 28px; letter-spacing: 6px" dir="ltr">{{ $code }}</strong>
</x-mail::panel>

{{ __('contract.mail.codeNote', ['minutes' => $minutes]) }}
</x-mail::message>
