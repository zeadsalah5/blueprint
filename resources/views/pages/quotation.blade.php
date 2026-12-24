{{-- The shell. What the customer changes and answers is the Livewire component. --}}
<x-layouts.document
    :title="__('quotation.title', ['reference' => $quotation->reference])"
    :data-quotation-view="$view ? route('api.quotation-views.time', $view) : null"
>
    @livewire('quotation-page', ['version' => $version])
    <noscript><x-ui.note>{{ __('quotation.noJs') }}</x-ui.note></noscript>
</x-layouts.document>
