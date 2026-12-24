<x-layouts.document
    :title="__('contract.title', ['reference' => $contract->reference])"
    :data-quotation-view="$view ? route('api.quotation-views.time', $view) : null"
>
    @livewire('contract-page', ['contract' => $contract])
    <noscript><x-ui.note>{{ __('contract.noJs') }}</x-ui.note></noscript>
</x-layouts.document>
