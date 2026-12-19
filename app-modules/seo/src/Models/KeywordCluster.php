<?php

declare(strict_types=1);

namespace Finishing\Seo\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A group of phrases that exactly one page is allowed to target.
 *
 * Keyword cannibalisation is two of your own pages competing for the same
 * query, and the fix is organisational rather than technical: decide which
 * page owns the phrase. The database enforces the decision — `seo_meta`
 * carries a unique `keyword_cluster_id` — and the admin explains it before
 * the constraint has to.
 *
 * `keywords` is a list, so the order an editor put them in is the priority
 * order they read back (ADR 35).
 *
 * @property int $id
 * @property string $ulid
 * @property string $locale
 * @property string $name
 * @property array<int, string> $keywords
 * @property string|null $notes
 */
class KeywordCluster extends Model
{
    use HasUlid;
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['locale', 'name', 'keywords', 'notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'keywords' => 'array',
        ];
    }

    /**
     * The one page that owns this cluster, if any has claimed it.
     *
     * @return HasOne<SeoMeta, $this>
     */
    public function owner(): HasOne
    {
        return $this->hasOne(SeoMeta::class);
    }

    /**
     * The phrases, blanks dropped and order preserved.
     *
     * @return list<string>
     */
    public function phrases(): array
    {
        $out = [];

        foreach ($this->keywords ?? [] as $keyword) {
            if (trim($keyword) !== '') {
                $out[] = trim($keyword);
            }
        }

        return $out;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['locale', 'name', 'keywords'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
