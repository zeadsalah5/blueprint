<x-mail::message>
{{ __('calc.mail.hello', ['name' => $customerName]) }}

{{ __('calc.mail.body', ['range' => \Finishing\Pricing\Support\PriceText::range($estimate->total_min, $estimate->total_max)]) }}

{{ __('calc.rangeNote') }}

{{ __('calc.reference', ['reference' => $estimate->lead_reference]) }}
</x-mail::message>
