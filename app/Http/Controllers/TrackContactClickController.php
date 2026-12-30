<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\LogVisit;
use Finishing\Analytics\Actions\RecordContactClick;
use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Support\VisitLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Where the browser reports a press on a phone number or a WhatsApp link. */
class TrackContactClickController extends Controller
{
    public function __invoke(Request $request, RecordContactClick $record): Response
    {
        $request->validate([
            'type' => ['required', Rule::enum(ContactType::class)],
            'path' => ['required', 'string', 'starts_with:/', 'max:1000'],
        ]);

        if (! Auth::guard('web')->check()) {
            $record->handle(
                ContactType::from($request->string('type')->toString()),
                LogVisit::describe($request, $request->string('path')->before('?')->toString()),
                VisitSource::tryFrom((string) $request->session()->get(VisitLog::CHANNEL_KEY)) ?? VisitSource::Direct,
            );
        }

        return response()->noContent();
    }
}
