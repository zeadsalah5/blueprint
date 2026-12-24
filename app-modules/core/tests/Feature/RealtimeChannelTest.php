<?php

declare(strict_types=1);

use Finishing\Core\Contracts\RealtimeChannel;
use Finishing\Core\Realtime\ChannelAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;
use function Pest\Laravel\travel;

uses(RefreshDatabase::class);

it('hands over what is newer than the cursor, on that channel only', function (): void {
    $live = app(RealtimeChannel::class);
    $live->publish('project.a', 'photo.added', ['n' => 1]);
    $start = $live->cursor('project.a');
    $live->publish('project.b', 'photo.added');
    $live->publish('project.a', 'message.added', ['n' => 2]);

    $answer = $live->since('project.a', $start);

    expect($answer['events'])->toHaveCount(1)
        ->and($answer['events'][0])->toMatchArray(['event' => 'message.added', 'payload' => ['n' => 2]])
        ->and($live->since('project.a', $answer['cursor']))->toBe(['cursor' => $answer['cursor'], 'events' => []]);
});

it('says nothing about a change that was rolled back', function (): void {
    $live = app(RealtimeChannel::class);

    try {
        DB::transaction(function () use ($live): void {
            $live->publish('project.a', 'photo.added');
            throw new RuntimeException('no');
        });
    } catch (RuntimeException) {
    }

    expect($live->cursor('project.a'))->toBe(0);
});

it('answers only a channel somebody has opened, to whoever its rule lets in', function (): void {
    app(RealtimeChannel::class)->publish('project.mine', 'photo.added');
    getJson('/live/project.mine')->assertForbidden();

    app(ChannelAccess::class)->allow('project', static fn (Request $request, string $id): bool => $id === 'mine');

    getJson('/live/project.mine')->assertOk()->assertJsonPath('events.0.event', 'photo.added')->assertJsonPath('wait', 15);
    getJson('/live/project.yours')->assertForbidden();
    getJson('/live/project')->assertForbidden();
    getJson('/live/lead.mine')->assertForbidden();
});

it('forgets updates after two days', function (): void {
    $live = app(RealtimeChannel::class);
    $live->publish('project.a', 'old');
    travel(3)->days();
    $live->publish('project.a', 'new');
    Artisan::call('realtime:prune');

    expect(array_column($live->since('project.a')['events'], 'event'))->toBe(['new']);
});
