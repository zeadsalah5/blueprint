{{-- Beside every consent box, once there is a published policy to read. --}}
@if (app(\App\Support\SiteChrome::class)->hasPage(\Finishing\Content\Enums\PageKey::Privacy))
    <a class="t-caption" href="{{ lroute('privacy') }}" target="_blank">{{ __('privacy') }}</a>
@endif
