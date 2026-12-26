<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Finishing\Aftercare\Actions\StopMaintenanceReminders;
use Finishing\Identity\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Reached from a reminder. It asks first, because mail scanners open every link they see. */
class StopRemindersController extends Controller
{
    public function __invoke(Request $request, string $customer, StopMaintenanceReminders $stop): View
    {
        $found = Customer::query()->where('ulid', $customer)->firstOrFail();

        if ($request->isMethod('post')) {
            $stop->handle($found);
        }

        return view('pages.stop-reminders', ['stopped' => $request->isMethod('post')]);
    }
}
