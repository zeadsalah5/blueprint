<x-mail::message>
وصل طلب جديد رقم {{ $lead->reference }} من {{ $lead->source->label() }}.

<x-mail::button :url="$url">
فتح الطلب
</x-mail::button>
</x-mail::message>
