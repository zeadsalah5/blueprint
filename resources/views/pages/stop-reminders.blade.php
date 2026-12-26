<x-layouts.document :title="__('notify.stop.title')">
    <section class="col wr">
        <h1 class="t-h2">{{ __('notify.stop.title') }}</h1>
        @if ($stopped)
            <p role="status">{{ __('aftercare.stop.done') }}</p>
        @else
            <p>{{ __($topic === \Finishing\Notifications\Enums\MessageTopic::Checks ? 'aftercare.stop.body' : 'notify.stop.site_reports') }}</p>
            <form method="post" action="{{ request()->fullUrl() }}">
                @csrf
                <button class="btn btn-primary" type="submit">{{ __('aftercare.stop.button') }}</button>
            </form>
        @endif
    </section>
</x-layouts.document>
