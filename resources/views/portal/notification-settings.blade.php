<x-layouts.portal :title="__('notify.settings')">
    <section class="fa-stack">
        <h1 class="fa-title">{{ __('notify.settings') }}</h1>
        @if (session('saved'))<p class="fa-bar" data-tone="ok" role="status">{{ __('notify.saved') }}</p>@endif
        <p class="fa-muted">{{ __('notify.always') }}</p>
        @if ($email)
            <form class="fa-card" method="post" action="{{ route('filament.portal.notification-settings.save') }}">
                @csrf
                <p>{{ __('notify.sendTo') }} <bdi dir="ltr">{{ $email }}</bdi></p>
                @foreach ($topics as $topic)
                    <label class="fa-pick">
                        <input type="checkbox" name="{{ $topic['key'] }}" value="1" @checked($topic['on'])>
                        <span><strong>{{ __('notify.topic.'.$topic['key']) }}</strong><span class="fa-muted fa-below">{{ __('notify.topic.'.$topic['key'].'.about') }}</span></span>
                    </label>
                @endforeach
                <button class="btn btn-primary" type="submit">{{ __('notify.save') }}</button>
            </form>
        @else
            <p class="fa-empty">{{ __('notify.noEmail') }}</p>
        @endif
        <p><a class="fa-link" href="{{ route('filament.portal.notifications') }}">{{ __('notify.back') }}</a></p>
    </section>
</x-layouts.portal>
