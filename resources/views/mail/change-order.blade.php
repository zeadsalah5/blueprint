<x-mail::message>
{{ __('portal.mail.orderBody', ['title' => $order->title]) }}

<x-mail::button :url="$url">
{{ __('portal.mail.orderButton') }}
</x-mail::button>
</x-mail::message>
