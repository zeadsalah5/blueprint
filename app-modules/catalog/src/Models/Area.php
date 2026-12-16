<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Database\Factories\AreaFactory;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Data\FaqData;
use Finishing\Core\Data\IconItemData;
use Finishing\Core\Support\LocalisedList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A place the company works in: governorate > city > district.
 *
 * ADR 27 keeps this a plain `parent_id` self-reference. The tree is three
 * levels deep and tens of rows wide, so PHP-side recursion over an
 * eager-loaded collection beats nested-set write amplification and uses no
 * vendor-specific SQL (ADR 25).
 *
 * Every node is seeded `is_active = false` (ADR 29): the company switches on
 * only the coverage it can really deliver, and `scopeActive()` is the single
 * gate the public site goes through.
 *
 * @property int $id
 * @property string $ulid
 * @property int|null $parent_id
 * @property string $slug
 * @property AreaLevel $level
 * @property string|null $latitude
 * @property string|null $longitude
 * @property array<int, array<string, string>>|null $notes
 * @property array<int, array<string, string>>|null $faqs
 * @property bool $is_active
 * @property int $sort
 * @property-read Area|null $parent
 * @property-read EloquentCollection<int, Area> $children
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $intro
 * @property-write array<string, string>|string $intro
 * @property-read AreaService|null $pivot the area_service row, when this model
 *   was loaded through Service::areas(); null on every other query
 */
class Area extends Model implements HasPublicImages
{
    /** @use HasFactory<AreaFactory> */
    use HasFactory;

    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    public const string MEDIA_COVER = 'cover';

    /** @var list<string> */
    protected $fillable = [
        'parent_id', 'name', 'intro', 'notes', 'faqs', 'slug', 'level',
        'latitude', 'longitude', 'is_active', 'sort',
    ];

    /** @var array<int, string> */
    public array $translatable = ['name', 'intro'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'intro' => 'array',
            'notes' => 'array',
            'faqs' => 'array',
            'level' => AreaLevel::class,
            'is_active' => 'boolean',
            'sort' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function newFactory(): AreaFactory
    {
        return AreaFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COVER)->singleFile();
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Area, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    /**
     * @return BelongsToMany<Service, $this, AreaService>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'area_service')
            ->using(AreaService::class)
            ->withPivot(['is_active', 'landing_page_id'])
            ->withTimestamps();
    }

    /**
     * Every node below this one, depth-first, parents before their children.
     *
     * Recursion in PHP rather than a recursive CTE: ADR 25 forbids
     * vendor-specific SQL and ADR 27 caps the tree at three levels, so the
     * cost is one query per node with children — a handful per page.
     *
     * @return EloquentCollection<int, Area>
     */
    public function descendants(): EloquentCollection
    {
        /** @var EloquentCollection<int, Area> $out */
        $out = new EloquentCollection;

        foreach ($this->children as $child) {
            $out->push($child);

            foreach ($child->descendants() as $deeper) {
                $out->push($deeper);
            }
        }

        return $out;
    }

    /**
     * This node's ancestors, nearest first. Used for breadcrumbs and for the
     * indented label in the admin.
     *
     * @return EloquentCollection<int, Area>
     */
    public function ancestors(): EloquentCollection
    {
        /** @var EloquentCollection<int, Area> $out */
        $out = new EloquentCollection;

        $node = $this->parent;

        while ($node instanceof self) {
            $out->push($node);
            $node = $node->parent;
        }

        return $out;
    }

    /**
     * The only gate the public site goes through.
     *
     * @param  Builder<Area>  $query
     * @return Builder<Area>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Area>  $query
     * @return Builder<Area>
     */
    public function scopeOfLevel(Builder $query, AreaLevel $level): Builder
    {
        return $query->where('level', $level);
    }

    /**
     * @param  Builder<Area>  $query
     * @return Builder<Area>
     */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * The local considerations panel on the area page.
     *
     * One JSON column of flat per-locale items rather than a translatable
     * list, for the reason `LocalisedList` explains. An area with nothing
     * local to say returns an empty list and the section is not rendered.
     *
     * @return list<IconItemData>
     */
    public function localNotes(?string $locale = null): array
    {
        return LocalisedList::iconItems($this->notes ?? [], $locale ?? app()->getLocale());
    }

    /**
     * The area's own questions. The seo module turns these into FAQPage
     * JSON-LD from phase 04.
     *
     * @return list<FaqData>
     */
    public function localFaqs(?string $locale = null): array
    {
        return LocalisedList::faqs($this->faqs ?? [], $locale ?? app()->getLocale());
    }

    /**
     * Name prefixed with em-dashes by depth, so a flat Filament table and a
     * parent select both read as a hierarchy without a tree plugin (ADR 30).
     */
    public function indentedName(?string $locale = null): string
    {
        $name = (string) $this->getTranslation('name', $locale ?? app()->getLocale());

        return str_repeat('— ', $this->level->depth()).$name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'parent_id', 'level', 'is_active', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
