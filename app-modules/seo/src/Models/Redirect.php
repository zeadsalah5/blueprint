<?php

declare(strict_types=1);

namespace Finishing\Seo\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * One old URL and where it goes now.
 *
 * Paths are stored without a leading slash, a host or a query string, so the
 * lookup is a single indexed equality check. It only ever runs on a request
 * that was about to 404, which is the cheapest place to put it: a site with
 * ten thousand redirects costs a healthy page nothing.
 *
 * @property int $id
 * @property string $ulid
 * @property string $from_path
 * @property string $to_path
 * @property int $status
 * @property string $source
 * @property bool $is_active
 * @property int $hits
 */
class Redirect extends Model
{
    use HasUlid;
    use LogsActivity;

    /** Written by the platform when a slug changed. */
    public const string SOURCE_AUTO = 'auto';

    /** Written by a person in the admin. */
    public const string SOURCE_MANUAL = 'manual';

    /** @var list<string> */
    protected $fillable = [
        'from_path', 'to_path', 'status', 'source', 'is_active', 'hits', 'last_hit_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'is_active' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Redirect>  $query
     * @return Builder<Redirect>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * A URL reduced to the key this table stores: no host, no leading slash,
     * no trailing slash, no query. Both the writer and the reader go through
     * here so they cannot disagree about the shape.
     */
    public static function normalise(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $path = is_string($path) ? $path : $url;

        return trim(rawurldecode($path), '/');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['from_path', 'to_path', 'status', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
