<?php

declare(strict_types=1);

namespace Finishing\Core\Models;

use Finishing\Core\Search\SearchType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One indexed record in one language.
 *
 * Derived data (see the migration): never edited, only rebuilt. It is a model
 * rather than a bare table so the morph relation can resolve a hit back to
 * its record when a caller needs more than the index holds.
 *
 * @property int $id
 * @property string $searchable_type
 * @property int $searchable_id
 * @property SearchType $type
 * @property string $locale
 * @property string $title
 * @property string|null $excerpt
 * @property string $body
 * @property string $url
 */
final class SearchDocument extends Model
{
    protected $table = 'search_documents';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SearchType::class,
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function searchable(): MorphTo
    {
        return $this->morphTo();
    }
}
