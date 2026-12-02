<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A single selling point under a service, rendered as an icon + title + line.
 *
 * No soft deletes: a feature is a child row an editor adds and removes freely
 * while writing the page, not business data anyone audits later (CLAUDE.md
 * puts soft deletes on business data only).
 *
 * @property int $id
 * @property string $ulid
 * @property int $service_id
 * @property string|null $icon
 * @property int $sort
 * @property-read string $title
 * @property-write array<string, string>|string $title
 * @property-read string $description
 * @property-write array<string, string>|string $description
 */
class ServiceFeature extends Model
{
    use HasTranslations;
    use HasUlid;
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['service_id', 'title', 'description', 'icon', 'sort'];

    /** @var array<int, string> */
    public array $translatable = ['title', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'description' => 'array',
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'icon', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
