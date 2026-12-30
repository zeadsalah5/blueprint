<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Database\Factories\AreaFactory;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Core\Concerns\HasFaqs;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Contracts\SearchableRecord;
use Finishing\Core\Data\IconItemData;
use Finishing\Core\Search\SearchType;
use Finishing\Core\Support\Locales;
use Finishing\Core\Support\LocalisedList;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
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
 * @property bool $is_active
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Area|null $parent
 * @property-read EloquentCollection<int, Area> $children
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $intro
 * @property-write array<string, string>|string $intro
 * @property-read string $intro_heading empty when the section has no heading
 * @property-write array<string, string>|string $intro_heading
 * @property-read AreaService|null $pivot the area_service row, when this model
 *   was loaded through Service::areas(); null on every other query
 */
class Area extends Model implements HasPublicImages, HasSeoMeta, SearchableRecord
{
    /** @use HasFactory<AreaFactory> */
    use HasFactory;

    use HasFaqs;
    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use InteractsWithSeo;
    use LogsActivity;
    use Searchable;
    use SoftDeletes;

    public const string MEDIA_COVER = 'cover';

    /** @var list<string> */
    protected $fillable = [
        'parent_id', 'name', 'intro', 'intro_heading', 'notes', 'slug', 'level',
        'latitude', 'longitude', 'is_active', 'sort',
    ];

    /** @var array<int, string> */
    public array $translatable = ['name', 'intro', 'intro_heading'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'intro' => 'array',
            'intro_heading' => 'array',
            'notes' => 'array',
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
     * Name prefixed with em-dashes by depth, so a flat Filament table and a
     * parent select both read as a hierarchy without a tree plugin (ADR 30).
     */
    public function indentedName(?string $locale = null): string
    {
        $name = (string) $this->getTranslation('name', $locale ?? app()->getLocale());

        return str_repeat('— ', $this->level->depth()).$name;
    }

    public function seoRouteName(): string
    {
        return 'areas.show';
    }

    public function seoRouteParameters(): string
    {
        return $this->slug;
    }

    /**
     * `is_active` is the single gate the public site goes through (ADR 29),
     * so it decides indexability too: an area the company has not switched on
     * answers 404 and is absent from the sitemap, and the two can never
     * disagree.
     */
    public function isSeoIndexable(): bool
    {
        return $this->is_active;
    }

    /**
     * The name, in each language the area's own text is written in. Without
     * its intro a page differs from the next area's by the name alone.
     *
     * @return array<string, string|null>
     */
    public function seoTranslations(): array
    {
        $texts = [$this->getTranslations('intro'), $this->notes ?? []];
        $out = [];

        foreach (Locales::SUPPORTED as $locale) {
            $name = trim((string) $this->getTranslation('name', $locale, false));
            $out[$locale] = $name === '' || ! LocalisedList::speaks($texts, $locale) ? null : $name;
        }

        return $out;
    }

    public function seoFallbackTitle(string $locale): string
    {
        return (string) $this->getTranslation('name', $locale);
    }

    public function seoFallbackDescription(string $locale): ?string
    {
        $intro = trim((string) $this->getTranslation('intro', $locale));

        if ($intro === '') {
            return null;
        }

        // The first paragraph only: a meta description is one sentence of
        // promise, not the page.
        $first = preg_split('/\R{2,}/', $intro) ?: [$intro];

        return trim((string) $first[0]);
    }

    public function seoImageCollection(): ?string
    {
        return self::MEDIA_COVER;
    }

    public function seoLastModified(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'parent_id', 'level', 'is_active', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function searchType(): SearchType
    {
        return SearchType::Area;
    }

    public function searchBody(string $locale): string
    {
        $parts = [
            (string) $this->getTranslation('intro', $locale, false),
            (string) $this->parent?->getTranslation('name', $locale, false),
        ];

        foreach ($this->faqList($locale) as $faq) {
            $parts[] = $faq->question;
            $parts[] = $faq->answer;
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', array_filter($parts))) ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [];
    }
}
