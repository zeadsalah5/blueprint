<?php

declare(strict_types=1);

namespace Finishing\Notifications\Providers;

use Finishing\Notifications\Channels\WhatsAppChannel;
use Finishing\Notifications\Contracts\WhatsAppSender;
use Finishing\Notifications\Support\UnavailableWhatsApp;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;

class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Phase 13 swaps this binding for a Business API driver; nothing that
        // sends a notification changes (ADR 24).
        $this->app->bind(WhatsAppSender::class, UnavailableWhatsApp::class);
    }

    public function boot(): void
    {
        Notification::extend('whatsapp', fn ($app): WhatsAppChannel => $app->make(WhatsAppChannel::class));
    }
}
