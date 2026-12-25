<x-mail::message>
{{ __('portal.mail.messageBody', ['reference' => $project->reference]) }}

<x-mail::button :url="$url">
{{ __('portal.mail.orderButton') }}
</x-mail::button>
</x-mail::message>
