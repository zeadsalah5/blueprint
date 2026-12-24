<?php

declare(strict_types=1);

namespace Finishing\Content\Models;

use Finishing\Content\Database\Factories\AuthorFactory;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Identity\Models\User;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * The engineer behind a byline.
 *
 * An E-E-A-T requirement, not decoration: blueprint section 5 asks for a real
 * named author with their experience on every article, because that is what
 * separates a finishing company's guide from scraped filler. The byline, the
 * bio box and the page at /authors/{slug} all read from here.
 *
 * Separate from `users` because the two have different lifetimes: an author
 * is public and outlives the staff login that may never have existed.
 *
 * @property int $id
 * @property string $ulid
 * @property int|null $user_id
 * @property string $slug
 * @property bool $is_active
 * @property Carbon|null $updated_at
 * @property array<int, array<string, string>>|null $credentials
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $role
 * @property-write array<string, string>|string $role
 * @property-read string $bio
 * @property-write array<string, string>|string $bio
 */
class Author extends Model implements HasPublicImages, HasSeoMeta
{
    /** @use HasFactory<AuthorFactory> */
    use HasFactory;

    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use InteractsWithSeo;
    use LogsActivity;
    use SoftDeletes;

    public const string MEDIA_PORTRAIT = 'portrait';

    /** @var list<string> */
    protected $fillable = ['user_id', 'name', 'role', 'bio', 'credentials', 'slug', 'is_active'];

    /** @var array<int, string> */
    public array $translatable = ['name', 'role', 'bio'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'role' => 'array',
            'bio' => 'array',
            'credentials' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): AuthorFactory
    {
        return AuthorFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_PORTRAIT)->singleFile();
    }

    // ---- HasSeo -----------------------------------------------------------

    public function seoRouteName(): string
    {
        return 'authors.show';
    }

    /**
     * @return array<string, mixed>
     */
    public function seoRouteParameters(): array
    {
        return ['slug' => $this->slug];
    }

    /** A profile with nothing written by them says nothing worth ranking. */
    public function isSeoIndexable(): bool
    {
        return $this->is_active && $this->posts()->published()->exists();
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
        return $this->getTranslation('bio', $locale, false) ?: null;
    }

    public function seoImageCollection(): ?string
    {
        return self::MEDIA_PORTRAIT;
    }

    public function seoLastModified(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'role', 'slug', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * The credentials line, in one language.
     *
     * A list of flat per-locale rows (ADR 37), because its order is the
     * editor's and spatie/laravel-settings-style nesting would not survive
     * the cast.
     *
     * @return list<string>
     */
    public function credentialList(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $out = [];

        foreach ($this->credentials ?? [] as $row) {
            foreach ([$locale, 'ar'] as $try) {
                $value = $row["text_{$try}"] ?? null;

                if (is_string($value) && trim($value) !== '') {
                    $out[] = trim($value);

                    break;
                }
            }
        }

        return $out;
    }
}
