<?php

declare(strict_types=1);

namespace Finishing\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Translatable\HasTranslations;

/**
 * One contextual link the platform put between two public records.
 *
 * Stored rather than worked out on render: the SEO tab counts a page's
 * internal links, and counting them any other way would mean rendering the
 * page to find out. `is_generated` is what lets a regeneration replace the
 * platform's own links without touching one an editor wrote.
 *
 * @property int $id
 * @property string $source_type
 * @property int $source_id
 * @property string $target_type
 * @property int $target_id
 * @property string $context
 * @property bool $is_generated
 * @property int $sort
 * @property-read string $anchor
 * @property-write array<string, string>|string $anchor
 */
class InternalLink extends Model
{
    use HasTranslations;

    /** @var list<string> */
    protected $fillable = [
        'source_type', 'source_id', 'target_type', 'target_id',
        'anchor', 'context', 'is_generated', 'sort',
    ];

    /** @var array<int, string> */
    public array $translatable = ['anchor'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'anchor' => 'array',
            'is_generated' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
