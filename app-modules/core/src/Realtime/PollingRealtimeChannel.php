<?php

declare(strict_types=1);

namespace Finishing\Core\Realtime;

use Carbon\CarbonImmutable;
use Finishing\Core\Contracts\RealtimeChannel;
use Illuminate\Support\Facades\DB;

/** Keeps updates in a table for the browser to ask about (ADR 21). */
final class PollingRealtimeChannel implements RealtimeChannel
{
    public const string TABLE = 'realtime_events';

    private const int SECONDS = 15;

    public function publish(string $channel, string $event, array $payload = []): void
    {
        // Ids are handed out at insert and seen at commit. Inserting inside a
        // long transaction would let a later id be read first, and the
        // browser's cursor would step over this one.
        DB::afterCommit(static function () use ($channel, $event, $payload): void {
            DB::table(self::TABLE)->insert([
                'channel' => $channel,
                'event' => $event,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
            ]);
        });
    }

    public function cursor(string $channel): int
    {
        return (int) DB::table(self::TABLE)->where('channel', $channel)->max('id');
    }

    public function since(string $channel, int $sinceId = 0, int $limit = 50): array
    {
        $events = [];

        foreach (DB::table(self::TABLE)->where('channel', $channel)->where('id', '>', $sinceId)->orderBy('id')->limit($limit)->get() as $row) {
            /** @var array<string, mixed> $payload */
            $payload = json_decode((string) $row->payload, true, flags: JSON_THROW_ON_ERROR);

            $events[] = [
                'id' => (int) $row->id,
                'event' => (string) $row->event,
                'payload' => $payload,
                'at' => CarbonImmutable::parse((string) $row->created_at, 'UTC')->toIso8601String(),
            ];
        }

        return ['cursor' => $events === [] ? $sinceId : $events[count($events) - 1]['id'], 'events' => $events];
    }

    public function pollInterval(): int
    {
        return self::SECONDS;
    }
}
