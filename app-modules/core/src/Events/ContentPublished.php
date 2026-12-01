<?php

declare(strict_types=1);

namespace Finishing\Core\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * Fired whenever a public record becomes visible.
 *
 * This lives in `core`, not in the module that publishes, because the
 * listeners belong elsewhere: `seo` rebuilds sitemaps from phase 04,
 * `analytics` records the change, and caches are invalidated in phase 08.
 * None of them may import a catalog or content model (CLAUDE.md), so the
 * event carries the type and the keys rather than the object graph.
 */
final class ContentPublished extends DomainEvent
{
    public function __construct(
        /** Eloquent class name, e.g. Finishing\Catalog\Models\Service. */
        public readonly string $modelClass,
        public readonly int $modelId,
        public readonly string $ulid,
        /** Short type key used by the sitemap splitter: service, area, post. */
        public readonly string $type,
        public readonly ?string $slug = null,
    ) {
        parent::__construct();
    }

    public static function from(Model $model, string $type): self
    {
        return new self(
            modelClass: $model::class,
            modelId: (int) $model->getKey(),
            ulid: (string) $model->getAttribute('ulid'),
            type: $type,
            slug: $model->getAttribute('slug') === null ? null : (string) $model->getAttribute('slug'),
        );
    }

    public function name(): string
    {
        return 'content.published';
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'model_class' => $this->modelClass,
            'model_id' => $this->modelId,
            'ulid' => $this->ulid,
            'type' => $this->type,
            'slug' => $this->slug,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
