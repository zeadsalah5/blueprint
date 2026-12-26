<x-mail::message>
{{ __('aftercare.mail.review.body', ['name' => $name]) }}

<x-mail::button :url="$link">
{{ __('aftercare.mail.review.button') }}
</x-mail::button>

{{ __('aftercare.mail.review.end') }}
</x-mail::message>
