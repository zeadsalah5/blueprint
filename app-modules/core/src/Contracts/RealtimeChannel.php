<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

/**
 * Delivers project updates to the client portal and the field app.
 *
 * ADR 21/24: shared hosting runs no long-lived process, so there is no Reverb
 * and no WebSocket. The polling driver stores updates and the client asks for
 * anything newer than a cursor. A VPS could bind a Reverb driver instead, and
 * no Livewire component or Blade view should need to change.
 */
interface RealtimeChannel
{
    /**
     * Publish an update onto a channel, once the current transaction commits.
     *
     * The payload says what changed, not the change itself: whoever listens
     * reads that from the page, where their permissions are checked.
     *
     * @param  string  $channel  e.g. "project.{ulid}".
     * @param  array<string, mixed>  $payload
     */
    public function publish(string $channel, string $event, array $payload = []): void;

    /** Where a page that has just been drawn starts listening from. */
    public function cursor(string $channel): int;

    /**
     * Fetch updates newer than $sinceId. The polling driver reads them from the
     * database; a socket driver may return an empty list and push instead.
     *
     * @return array{cursor: int, events: list<array{id: int, event: string, payload: array<string, mixed>, at: string}>}
     */
    public function since(string $channel, int $sinceId = 0, int $limit = 50): array;

    /**
     * How long the client should wait before asking again, in seconds.
     * A socket driver returns 0, which tells the UI not to poll at all.
     */
    public function pollInterval(): int;
}
