<?php

declare(strict_types=1);

namespace Finishing\Content\Models;

use Finishing\Content\Enums\PageKey;
use Finishing\Content\Support\ArticleBody;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * About, privacy and terms: a fixed set of pages an editor writes, made of the
 * same blocks as an article.
 *
 * @property int $id
 * @property string $ulid
 * @property PageKey $key
 * @property PublishStatus $status
 * @property Carbon|null $published_at
 * @property array<int, array<string, mixed>>|null $body
 * @property Carbon|null $updated_at
 * @property-read string $title
 * @property-write array<string, string>|string $title
 * @property-read string $excerpt
 * @property-write array<string, string>|string $excerpt
 */
class Page extends Model implements HasSeoMeta
{
    use HasTranslations;
    use HasUlid;
    use InteractsWithSeo;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['key', 'title', 'excerpt', 'body', 'status', 'published_at'];

    /** @var array<int, string> */
    public array $translatable = ['title', 'excerpt'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => PageKey::class,
            'title' => 'array',
            'excerpt' => 'array',
            'body' => 'array',
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        // The body too: what a privacy policy said on a given day matters.
        return LogOptions::defaults()->logOnly(['title', 'body', 'status'])->logOnlyDirty()->dontLogEmptyChanges();
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published;
    }

    /**
     * Whether it was written in this language.
     *
     * It looks for the language's own text. Rendering falls back to Arabic, so
     * asking what would be printed would always say yes.
     */
    public function speaks(string $locale): bool
    {
        $written = false;
        $body = $this->body ?? [];

        array_walk_recursive($body, static function (mixed $value, int|string $key) use ($locale, &$written): void {
            $written = $written || (($key === $locale || str_ends_with((string) $key, '_'.$locale))
                && is_string($value) && trim($value) !== '');
        });

        return $written && trim((string) $this->getTranslation('title', $locale, false)) !== '';
    }

    public function seoRouteName(): string
    {
        return $this->key->value;
    }

    /**
     * @return array<string, mixed>
     */
    public function seoRouteParameters(): array
    {
        return [];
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
            'ar' => $this->speaks('ar') ? (string) $this->getTranslation('title', 'ar') : null,
            'en' => $this->speaks('en') ? (string) $this->getTranslation('title', 'en') : null,
        ];
    }

    public function seoFallbackTitle(string $locale): string
    {
        return (string) $this->getTranslation('title', $locale);
    }

    public function seoFallbackDescription(string $locale): ?string
    {
        return trim((string) $this->getTranslation('excerpt', $locale, false)) ?: ArticleBody::lead($this->body ?? [], $locale);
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
