<?php

declare(strict_types=1);

namespace Finishing\Notifications\Livewire;

use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Enums\NotificationFeature;
use Finishing\Notifications\Models\CustomerNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** How many notifications the customer has not seen. It asks every minute: there is no socket on this host. */
class PortalBell extends Component
{
    public function render(): View
    {
        $customer = Auth::guard('customer')->user();

        return view('livewire.portal-bell', [
            'unread' => $customer instanceof Customer && NotificationFeature::CustomerMessages->isOn()
                ? CustomerNotification::query()->where('customer_id', $customer->id)->whereNull('read_at')->count()
                : null,
        ]);
    }
}
