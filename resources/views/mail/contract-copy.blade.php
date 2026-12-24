<x-mail::message>
{{ __('calc.mail.hello', ['name' => $contract->customer_name]) }}

{{ __('contract.mail.copyBody', ['reference' => $contract->reference]) }}
</x-mail::message>
