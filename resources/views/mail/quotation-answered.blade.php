<x-mail::message>
{{ $headline }}: {{ $quotation->customer_name }} — {{ $quotation->reference }}

@if ($answer)
{{ $answer }}
@endif

<x-mail::button :url="$url">
فتح العرض
</x-mail::button>
</x-mail::message>
