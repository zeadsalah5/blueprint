<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Finishing\Core\Contracts\RealtimeChannel;
use Finishing\Core\Realtime\ChannelAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Answers "anything new?" for the polling driver. */
class RealtimeController extends Controller
{
    public function __invoke(Request $request, string $channel, ChannelAccess $access, RealtimeChannel $realtime): JsonResponse
    {
        abort_unless($access->check($request, $channel), 403);

        return response()
            ->json([...$realtime->since($channel, max(0, $request->integer('since'))), 'wait' => $realtime->pollInterval()])
            ->header('Cache-Control', 'no-store');
    }
}
