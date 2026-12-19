<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Data\FaqData;
use Finishing\Core\Data\IconItemData;
use Finishing\Core\Data\StepData;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Support\Locales;
use Finishing\Core\Support\LocalisedList;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * One service x area page: /services/apartment-finishing/new-cairo.
 *
 * These are the platform's main organic surface and its biggest risk. A
 * hundred of them generated from a template is a doorway-page penalty, so
 * this model holds only content written for one place — and
 * `PublishLandingPage` refuses to publish a page that has not earned it.
 *
 * It has no slug of its own: the URL is the service's and the area's, so it
 * cannot drift out of step with either, and renaming one is already covered
 * by the redirect that rename writes.
 *
 * `intro` is translatable prose; `facts`, `steps` and `faqs` are ordered
 * lists of translated items in one JSON column each (ADR 35, ADR 37).
 *
 * @property int $id
 * @property string $ulid
 * @property int $service_id
 * @property int $area_id
 * @property array<int, array<string, string>>|null $facts
 * @property array<int, array<string, string>>|null $steps
 * @property array<int, array<string, string>>|null $faqs
 * @property PublishStatus $status
 * @property Carbon|null $published_at
 * @property int|null $similarity_percent
 * @property Carbon|null $checked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $intro
 * @property-write array<string, string>|string $intro
 */
class LandingPage extends Model implements HasSeoMeta
{
    use HasTranslations;
    use HasUlid;
    use InteractsWithSeo;
    use LogsActivity;
    use SoftDeletes;

    /** The gate's floor, from docs/blueprint.md section 5. */
    public const int MINIMUM_WORDS = 300;

    /** Above this, two landing pages are the same page twice. */
    public const int MAXIMUM_SIMILARITY = 60;

    /** @var list<string> */
    protected $fillable = [
        'service_id', 'area_id', 'intro', 'facts', 'steps', 'faqs',
        'status', 'published_at', 'similarity_percent', 'checked_at',
    ];

    /** @var array<int, string> */
    public array $translatable = ['intro'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'intro' => 'array',
            'facts' => 'array',
            'steps' => 'array',
            'faqs' => 'array',
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
            'checked_at' => 'datetime',
            'similarity_percent' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @param  Builder<LandingPage>  $query
     * @return Builder<LandingPage>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status->isPublic();
    }

    /**
     * The page's own prose, as the gate counts it.
     */
    public function introText(?string $locale = null): string
    {
        return trim((string) $this->getTranslation('intro', $locale ?? Locales::DEFAULT, false));
    }

    /**
     * Words in the primary locale's intro. Arabic has no capitals and few
     * hyphens, so splitting on whitespace is both accurate enough and the
     * same measure a person would make by eye.
     */
    public function wordCount(): int
    {
        $words = preg_split('/\s+/u', $this->introText(), -1, PREG_SPLIT_NO_EMPTY);

        return $words === false ? 0 : count($words);
    }

    /**
     * The intro split into paragraphs on blank lines, the way the area page
     * does it — an editor writing 300 words needs more than one.
     *
     * @return list<string>
     */
    public function introParagraphs(?string $locale = null): array
    {
        $out = [];

        foreach (preg_split('/\R{2,}/', $this->introText($locale)) ?: [] as $chunk) {
            $chunk = trim($chunk);

            if ($chunk !== '') {
                $out[] = $chunk;
            }
        }

        return $out;
    }

    /**
     * @return list<IconItemData> the "when finishing in …" fact box
     */
    public function localFacts(?string $locale = null): array
    {
        return LocalisedList::iconItems($this->facts ?? [], $locale ?? app()->getLocale());
    }

    /**
     * @return list<StepData>
     */
    public function localSteps(?string $locale = null): array
    {
        return LocalisedList::steps($this->steps ?? [], $locale ?? app()->getLocale());
    }

    /**
     * @return list<FaqData>
     */
    public function localFaqs(?string $locale = null): array
    {
        return LocalisedList::faqs($this->faqs ?? [], $locale ?? app()->getLocale());
    }

    public function seoRouteName(): string
    {
        return 'landing.show';
    }

    /**
     * @return array<string, mixed>
     */
    public function seoRouteParameters(): array
    {
        // Both are non-nullable foreign keys with a cascading delete, so a
        // landing page without either cannot exist.
        return [
            'service' => $this->service->slug ?? '',
            'area' => $this->area->slug ?? '',
        ];
    }

    public function isSeoIndexable(): bool
    {
        return $this->isPublished();
    }

    /**
     * Both languages, or neither: the pair comes from the intro, because that
     * is the page's own content. A landing page with an Arabic intro and no
     * English one has no English page worth advertising.
     *
     * @return array<string, string|null>
     */
    public function seoTranslations(): array
    {
        $out = [];

        foreach (Locales::SUPPORTED as $locale) {
            $out[$locale] = $this->introText($locale) === '' ? null : $this->introText($locale);
        }

        return $out;
    }

    public function seoFallbackTitle(string $locale): string
    {
        $service = $this->service;
        $area = $this->area;

        if ($service === null || $area === null) {
            return '';
        }

        return (string) __('landing.title', [
            'service' => $service->getTranslation('name', $locale),
            'area' => $area->getTranslation('name', $locale),
        ], $locale);
    }

    public function seoFallbackDescription(string $locale): ?string
    {
        $intro = $this->introText($locale);

        return $intro === '' ? null : $intro;
    }

    public function seoImageCollection(): ?string
    {
        // The page shows the area's cover; it owns no image of its own.
        return null;
    }

    public function seoLastModified(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['service_id', 'area_id', 'status', 'published_at', 'similarity_percent'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
