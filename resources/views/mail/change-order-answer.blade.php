<x-mail::message>
{{ $headline }}: {{ $order->title }} — {{ $order->reference }}

@if ($order->rejection_reason)
{{ $order->rejection_reason }}
@endif

<x-mail::button :url="$url">
فتح المشروع
</x-mail::button>
</x-mail::message>
