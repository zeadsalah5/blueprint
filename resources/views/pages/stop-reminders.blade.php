<x-layouts.document :title="__('aftercare.stop.title')">
    <section class="col wr">
        <h1 class="t-h2">{{ __('aftercare.stop.title') }}</h1>
        @if ($stopped)
            <p role="status">{{ __('aftercare.stop.done') }}</p>
        @else
            <p>{{ __('aftercare.stop.body') }}</p>
            <form method="post" action="{{ request()->fullUrl() }}">
                @csrf
                <button class="btn btn-primary" type="submit">{{ __('aftercare.stop.button') }}</button>
            </form>
        @endif
    </section>
</x-layouts.document>
