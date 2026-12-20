<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Models;

use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Portfolio\Database\Factories\ShowcaseImageFactory;
use Finishing\Portfolio\Enums\ProjectStage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * One photo in a case study's gallery.
 *
 * A row, not a media-library custom property: the photo has a stage, a place
 * in that stage's order, and alt text and a caption in two languages. Only
 * the file itself lives in the media library, in a single-file collection on
 * this row, which is what gives it the platform's conversion set (ADR 32).
 *
 * `alt` is not nullable. An image with no alt text fails the SEO checklist
 * and is invisible to anyone using a screen reader, so the form requires it
 * rather than the page apologising for it later.
 *
 * @property int $id
 * @property string $ulid
 * @property int $projects_showcase_id
 * @property ProjectStage $stage
 * @property int $sort
 * @property-read string $alt
 * @property-write array<string, string>|string $alt
 * @property-read string $caption
 * @property-write array<string, string>|string $caption
 */
class ShowcaseImage extends Model implements HasPublicImages
{
    /** @use HasFactory<ShowcaseImageFactory> */
    use HasFactory;

    use HasImageConversions;
    use HasTranslations;
    use HasUlid;

    public const string MEDIA_PHOTO = 'photo';

    protected $table = 'showcase_images';

    /** @var list<string> */
    protected $fillable = ['projects_showcase_id', 'stage', 'alt', 'caption', 'sort'];

    /** @var array<int, string> */
    public array $translatable = ['alt', 'caption'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alt' => 'array',
            'caption' => 'array',
            'stage' => ProjectStage::class,
            'sort' => 'integer',
        ];
    }

    protected static function newFactory(): ShowcaseImageFactory
    {
        return ShowcaseImageFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_PHOTO)->singleFile();
    }

    /**
     * @return BelongsTo<ShowcaseProject, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(ShowcaseProject::class, 'projects_showcase_id');
    }
}
