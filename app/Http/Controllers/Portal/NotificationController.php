<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Actions\MarkNotificationsRead;
use Finishing\Notifications\Actions\SetPreference;
use Finishing\Notifications\Enums\MessageTopic;
use Finishing\Notifications\Enums\NotificationFeature;
use Finishing\Notifications\Models\CustomerNotification;
use Finishing\Notifications\Models\NotificationPreference;
use Finishing\Projects\Support\ProjectAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The customer's own list, and which emails they want. */
class NotificationController extends Controller
{
    public function index(MarkNotificationsRead $read): View
    {
        $customer = $this->customer();
        $page = CustomerNotification::query()->where('customer_id', $customer->id)->latest('id')->simplePaginate(20);

        // The rows are already loaded, so this visit still shows which ones are new.
        $read->handle($customer, (int) CustomerNotification::query()->where('customer_id', $customer->id)->max('id'));

        return view('portal.notifications', ['page' => $page]);
    }

    public function settings(): View
    {
        $customer = $this->customer();

        return view('portal.notification-settings', [
            'email' => $customer->email,
            'topics' => array_map(static fn (MessageTopic $topic): array => [
                'key' => $topic->value, 'on' => NotificationPreference::allowsEmail($customer->id, $topic),
            ], MessageTopic::cases()),
        ]);
    }

    public function save(Request $request, SetPreference $preference): RedirectResponse
    {
        $customer = $this->customer();

        foreach (MessageTopic::cases() as $topic) {
            $preference->handle($customer, $topic, $request->boolean($topic->value));
        }

        return redirect()->route('filament.portal.notification-settings')->with('saved', true);
    }

    private function customer(): Customer
    {
        abort_unless(NotificationFeature::CustomerMessages->isOn(), 404);

        return ProjectAccess::customer() ?? abort(404);
    }
}
