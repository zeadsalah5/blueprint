<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Actions\SetPreference;
use Finishing\Notifications\Enums\MessageTopic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Reached from a reminder. It asks first, because mail scanners open every link they see. */
class StopRemindersController extends Controller
{
    public function __invoke(Request $request, string $customer, SetPreference $preference): View
    {
        // Links sent before there was more than one topic name none.
        $topic = MessageTopic::tryFrom((string) $request->query('topic', MessageTopic::Checks->value)) ?? abort(404);
        $found = Customer::query()->where('ulid', $customer)->firstOrFail();

        if ($request->isMethod('post')) {
            $preference->handle($found, $topic, false);
        }

        return view('pages.stop-reminders', ['stopped' => $request->isMethod('post'), 'topic' => $topic]);
    }
}
