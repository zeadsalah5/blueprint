<?php

declare(strict_types=1);

namespace Finishing\Content\Models;

use Finishing\Content\Database\Factories\PostCategoryFactory;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A blog category, served at `/blog/category/{slug}`.
 *
 * A post has exactly one, which is why the category is not in the article's
 * URL (ADR 8): re-categorising a post would otherwise move it and need a
 * redirect. The category still owns a page of its own, because "أدلة
 * التشطيب" is a search term in its own right.
 *
 * @property int $id
 * @property string $ulid
 * @property string $slug
 * @property string|null $icon
 * @property bool $is_active
 * @property int $sort
 * @property Carbon|null $updated_at
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $description
 * @property-write array<string, string>|string $description
 */
class PostCategory extends Model implements HasSeoMeta
{
    /** @use HasFactory<PostCategoryFactory> */
    use HasFactory;

    use HasTranslations;
    use HasUlid;
    use InteractsWithSeo;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'description', 'slug', 'icon', 'is_active', 'sort'];

    /** @var array<int, string> */
    public array $translatable = ['name', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    protected static function newFactory(): PostCategoryFactory
    {
        return PostCategoryFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'is_active', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function publishedPosts(): HasMany
    {
        return $this->posts()->where('status', PublishStatus::Published)->latest('published_at');
    }

    public function seoRouteName(): string
    {
        return 'blog.category';
    }

    /**
     * @return array<string, mixed>
     */
    public function seoRouteParameters(): array
    {
        return ['slug' => $this->slug];
    }

    /**
     * A category with nothing published in it is an empty page, so it is not
     * served and not listed: a crawler following it would find a heading and
     * no articles.
     */
    public function isSeoIndexable(): bool
    {
        return $this->is_active && $this->publishedPosts()->exists();
    }

    /**
     * @return array<string, string|null>
     */
    public function seoTranslations(): array
    {
        return [
            'ar' => $this->getTranslation('name', 'ar', false) ?: null,
            'en' => $this->getTranslation('name', 'en', false) ?: null,
        ];
    }

    public function seoFallbackTitle(string $locale): string
    {
        return (string) $this->getTranslation('name', $locale);
    }

    public function seoFallbackDescription(string $locale): ?string
    {
        $value = trim((string) $this->getTranslation('description', $locale, false));

        return $value === '' ? null : $value;
    }

    public function seoImageCollection(): ?string
    {
        return null;
    }

    public function seoLastModified(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }
}
