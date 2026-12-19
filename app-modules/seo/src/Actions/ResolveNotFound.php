<?php

declare(strict_types=1);

namespace Finishing\Seo\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Seo\Models\NotFoundHit;
use Finishing\Seo\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * What to do with a request that found nothing.
 *
 * Either there is a redirect for it, and the visitor goes to the live page
 * with a 301; or there is not, and the path is counted so somebody can
 * decide. Both halves run here rather than in middleware, because this is
 * the one moment they are needed and a middleware would charge every healthy
 * request for the privilege.
 *
 * Counting is an atomic increment, not a read-modify-write: a dead link a
 * crawler is hammering would otherwise lose most of its hits to races, and
 * the count is the only thing that tells a person which dead link matters.
 */
final class ResolveNotFound implements Action
{
    public function handle(Request $request): ?RedirectResponse
    {
        $path = Redirect::normalise($request->path());

        $redirect = Redirect::query()
            ->active()
            ->where('from_path', $path)
            ->first();

        if ($redirect !== null) {
            Redirect::query()->whereKey($redirect->getKey())->update([
                'hits' => DB::raw('hits + 1'),
                'last_hit_at' => now(),
            ]);

            $target = $redirect->to_path === '' ? '/' : '/'.$redirect->to_path;

            // Keep the query string: a redirect must not silently drop the
            // campaign parameters a visitor arrived with.
            $query = $request->getQueryString();

            return new RedirectResponse(
                url($target).($query === null ? '' : '?'.$query),
                $redirect->status,
            );
        }

        $this->log($path, $request->headers->get('referer'));

        return null;
    }

    private function log(string $path, ?string $referrer): void
    {
        if ($path === '' || mb_strlen($path) > 255) {
            return;
        }

        $hit = NotFoundHit::query()->firstOrCreate(
            ['path' => $path],
            ['hits' => 0, 'last_referrer' => $referrer, 'last_hit_at' => now()],
        );

        NotFoundHit::query()->whereKey($hit->getKey())->update([
            'hits' => DB::raw('hits + 1'),
            'last_referrer' => $referrer,
            'last_hit_at' => now(),
        ]);
    }
}
