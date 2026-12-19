<?php

declare(strict_types=1);

namespace Finishing\Seo\Models;

use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * The editor's overrides for one public record.
 *
 * Everything here is optional on purpose. With no row at all a page still has
 * a correct title, description and canonical, built from the record by
 * `BuildSeoData` — so an editor can publish a service without opening the SEO
 * tab, and the tab only ever holds what they chose to say differently.
 *
 * @property int $id
 * @property string $ulid
 * @property string $seoable_type
 * @property int $seoable_id
 * @property string|null $canonical
 * @property string|null $robots
 * @property array<string, mixed>|null $schema_overrides
 * @property int|null $keyword_cluster_id
 * @property-read string $title
 * @property-write array<string, string>|string $title
 * @property-read string $description
 * @property-write array<string, string>|string $description
 */
class SeoMeta extends Model implements HasPublicImages
{
    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use LogsActivity;

    /** The share-card image, when the record's own image is not the right one. */
    public const string MEDIA_OG = 'og';

    protected $table = 'seo_meta';

    /** @var list<string> */
    protected $fillable = [
        'title', 'description', 'canonical', 'robots',
        'schema_overrides', 'keyword_cluster_id',
    ];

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
            'schema_overrides' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_OG)->singleFile();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<KeywordCluster, $this>
     */
    public function keywordCluster(): BelongsTo
    {
        return $this->belongsTo(KeywordCluster::class);
    }

    /**
     * One translated override, or null when the editor left it blank — which
     * is what tells the engine to fall back to the record itself.
     */
    public function override(string $field, string $locale): ?string
    {
        $value = trim((string) $this->getTranslation($field, $locale, false));

        return $value === '' ? null : $value;
    }

    /**
     * The absolute URL of the share-card image, or null.
     *
     * The original upload, not a conversion: a crawler wants one URL at a
     * predictable size, and the platform's srcset widths exist for responsive
     * layout rather than for Open Graph.
     */
    public function ogImageUrl(): ?string
    {
        $media = $this->getFirstMedia(self::MEDIA_OG);

        return $media?->getFullUrl();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'description', 'canonical', 'robots', 'keyword_cluster_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
