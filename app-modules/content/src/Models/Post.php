<?php

declare(strict_types=1);

namespace Finishing\Content\Models;

use Finishing\Catalog\Models\Service;
use Finishing\Content\Database\Factories\PostFactory;
use Finishing\Content\Support\ArticleBody;
use Finishing\Core\Concerns\HasFaqs;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Contracts\SearchableRecord;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Search\SearchType;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * An article, served at `/blog/{slug}` (ADR 8).
 *
 * The body is Filament Builder blocks from a closed set (`BlockType`), so the
 * template can draw every one of them and an editor cannot produce a block
 * the page has no design for. `reading_minutes` is derived on save rather
 * than counted on render: the card, the meta line and the search index each
 * want it, and none of them should re-walk the body to get it.
 *
 * @property int $id
 * @property string $ulid
 * @property int $post_category_id
 * @property int|null $author_id
 * @property string|null $byline
 * @property string $slug
 * @property int $reading_minutes
 * @property PublishStatus $status
 * @property Carbon|null $published_at
 * @property bool $is_featured
 * @property array<int, array<string, mixed>>|null $body
 * @property Carbon|null $updated_at
 * @property-read string $title
 * @property-write array<string, string>|string $title
 * @property-read string $excerpt
 * @property-write array<string, string>|string $excerpt
 */
class Post extends Model implements HasPublicImages, HasSeoMeta, SearchableRecord
{
    /** @use HasFactory<PostFactory> */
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
        'post_category_id', 'author_id', 'byline', 'title', 'excerpt', 'body',
        'slug', 'reading_minutes', 'status', 'published_at', 'is_featured',
    ];

    /** @var array<int, string> */
    public array $translatable = ['title', 'excerpt'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'excerpt' => 'array',
            'body' => 'array',
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'reading_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Derived, never typed: an editor who rewrites half the article does
        // not have to remember to update the number beside its title.
        static::saving(static function (self $post): void {
            $post->reading_minutes = ArticleBody::readingMinutes($post->body ?? []);
        });
    }

    protected static function newFactory(): PostFactory
    {
        return PostFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COVER)->singleFile();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'slug', 'status', 'published_at', 'post_category_id', 'author_id', 'byline'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<PostCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    /**
     * @return BelongsTo<Author, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /** The saved author, or the name typed on the article when there is none. */
    public function authorName(string $locale): ?string
    {
        $name = $this->author === null ? $this->byline : $this->author->getTranslation('name', $locale);
        $name = trim((string) $name);

        return $name === '' ? null : $name;
    }

    /**
     * The services this article is about, which is what puts it in the
     * "related reading" band on a service page.
     *
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withPivot('sort')->withTimestamps()->orderBy('post_service.sort');
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    // ---- HasSeo -----------------------------------------------------------

    public function seoRouteName(): string
    {
        return 'blog.show';
    }

    /**
     * @return array<string, mixed>
     */
    public function seoRouteParameters(): array
    {
        return ['slug' => $this->slug];
    }

    public function isSeoIndexable(): bool
    {
        return $this->isPublished();
    }

    /**
     * @return array<string, string|null>
     */
    public function seoTranslations(): array
    {
        return [
            'ar' => $this->getTranslation('title', 'ar', false) ?: null,
            'en' => $this->getTranslation('title', 'en', false) ?: null,
        ];
    }

    public function seoFallbackTitle(string $locale): string
    {
        return (string) $this->getTranslation('title', $locale);
    }

    public function seoFallbackDescription(string $locale): ?string
    {
        $value = trim((string) $this->getTranslation('excerpt', $locale, false));

        if ($value !== '') {
            return $value;
        }

        // The lead paragraph is written to be the article's answer in one
        // breath, which is exactly what a meta description wants.
        return ArticleBody::lead($this->body ?? [], $locale);
    }

    public function seoImageCollection(): ?string
    {
        return self::MEDIA_COVER;
    }

    public function seoLastModified(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    // ---- SearchableRecord --------------------------------------------------

    public function searchType(): SearchType
    {
        return SearchType::Article;
    }

    public function searchBody(string $locale): string
    {
        return ArticleBody::plainText($this->body ?? [], $locale);
    }

    /**
     * Scout syncs through this platform's own engine, which reads the
     * contract above rather than an array of columns — see
     * Finishing\Core\Search\Engines\SearchDocumentEngine.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [];
    }
}
