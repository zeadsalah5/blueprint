<?php

declare(strict_types=1);

namespace Finishing\Seo\Data;

use Illuminate\Database\Eloquent\Model;

/**
 * One generated link: who points at whom, and in what context.
 *
 * The anchor is deliberately absent. The text shown is the target's own
 * name, read at render time, so renaming a service corrects every link to it
 * at once — a copied string would have to be found and fixed.
 */
final class LinkPair
{
    /**
     * @param  class-string<Model>  $sourceType
     * @param  class-string<Model>  $targetType
     */
    public function __construct(
        public readonly string $sourceType,
        public readonly int $sourceId,
        public readonly string $targetType,
        public readonly int $targetId,
        public readonly string $context,
        public readonly int $sort = 0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toRow(\DateTimeInterface $now): array
    {
        return [
            'source_type' => $this->sourceType,
            'source_id' => $this->sourceId,
            'target_type' => $this->targetType,
            'target_id' => $this->targetId,
            'anchor' => null,
            'context' => $this->context,
            'is_generated' => true,
            'sort' => $this->sort,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
