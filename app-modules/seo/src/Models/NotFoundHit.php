<?php

declare(strict_types=1);

namespace Finishing\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A path somebody asked for that does not exist, and how often.
 *
 * Evidence, not a decision: the admin turns a row with a high count into a
 * redirect. Kept apart from `redirects` for exactly that reason — mixing the
 * two would make it impossible to tell a rule the company made from a
 * symptom it has not looked at yet.
 *
 * One row per path with a counter rather than one row per hit: a crawler
 * finding a dead link will ask for it thousands of times, and the useful
 * fact is which paths, not when each attempt was.
 *
 * @property int $id
 * @property string $path
 * @property int $hits
 * @property string|null $last_referrer
 */
class NotFoundHit extends Model
{
    protected $table = 'not_found_hits';

    /** @var list<string> */
    protected $fillable = ['path', 'hits', 'last_referrer', 'last_hit_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }
}
