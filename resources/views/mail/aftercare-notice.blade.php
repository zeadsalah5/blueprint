<x-mail::message>
{{ __('aftercare.mail.'.$kind.'.body', $words) }}

<x-mail::button :url="$url">
{{ __('aftercare.mail.button') }}
</x-mail::button>
</x-mail::message>
