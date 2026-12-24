<x-mail::message>
{{ $contract->customer_name }} وقّع العقد {{ $contract->reference }} بقيمة {{ $total }}، والمشروع اتفتح.

<x-mail::button :url="$url">
فتح العقد
</x-mail::button>
</x-mail::message>
