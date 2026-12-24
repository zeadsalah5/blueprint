<?php

declare(strict_types=1);

namespace Finishing\Core\Realtime;

use Closure;
use Illuminate\Http\Request;

/**
 * Who may listen to which channel.
 *
 * The module that publishes on a kind of channel also says who may hear it. A
 * kind nobody has spoken for is closed.
 */
final class ChannelAccess
{
    /** @var array<string, Closure(Request, string): bool> */
    private array $rules = [];

    /**
     * @param  string  $kind  The part before the dot: "project" for "project.{ulid}".
     * @param  Closure(Request, string): bool  $rule
     */
    public function allow(string $kind, Closure $rule): void
    {
        $this->rules[$kind] = $rule;
    }

    public function check(Request $request, string $channel): bool
    {
        [$kind, $id] = [...explode('.', $channel, 2), ''];

        return $id !== '' && isset($this->rules[$kind]) && $this->rules[$kind]($request, $id);
    }
}
