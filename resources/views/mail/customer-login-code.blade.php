<x-mail::message>
{{ __('portal.mail.body', ['minutes' => $minutes]) }}

<x-mail::panel>
<span dir="ltr" style="font-size: 28px; font-weight: 700; letter-spacing: 6px">{{ $code }}</span>
</x-mail::panel>

{{ __('portal.mail.ignore') }}
</x-mail::message>
