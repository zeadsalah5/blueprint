<?php

declare(strict_types=1);

namespace Finishing\Seo\Concerns;

use Finishing\Seo\Contracts\HasSeoMeta;
use Finishing\Seo\Models\SeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Gives a public record its `seo_meta` row.
 *
 * The model still has to answer `HasSeo` itself — where it lives, whether it
 * may be indexed, what its title falls back to — because only the model knows
 * that. This trait is just the storage half, and `seoMeta()` creates the row
 * lazily so the SEO tab has something to bind to without every record
 * carrying an empty row from the day it is made.
 *
 * @phpstan-require-implements HasSeoMeta
 *
 * @phpstan-require-extends Model
 */
trait InteractsWithSeo
{
    /**
     * @return MorphOne<SeoMeta, $this>
     */
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * The row if there is one, without creating it — what the public site
     * reads on every request.
     */
    public function seoMetaOrNull(): ?SeoMeta
    {
        $meta = $this->seo;

        return $meta instanceof SeoMeta ? $meta : null;
    }

    /**
     * The row, created on demand. Used by the admin form; the public site
     * goes through `seoMetaOrNull()` and copes with null.
     */
    public function seoMeta(): SeoMeta
    {
        $meta = $this->seo;

        if ($meta instanceof SeoMeta) {
            return $meta;
        }

        $meta = $this->seo()->make();
        $meta->save();

        $this->setRelation('seo', $meta);

        return $meta;
    }

    /**
     * Drop the SEO row with the record.
     *
     * A soft-deleted service keeps its meta, because restoring it should
     * bring the meta back. A record that is really gone must not leave an
     * orphan pointing at an id that may later belong to something else —
     * polymorphic rows have no foreign key to cascade for them.
     */
    protected static function bootInteractsWithSeo(): void
    {
        $drop = static function (Model $model): void {
            if ($model instanceof HasSeoMeta) {
                $model->seo()->delete();
            }
        };

        // A soft-deleting model keeps its meta until the record is really
        // gone, so restoring one brings its SEO back with it.
        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::forceDeleted($drop);

            return;
        }

        static::deleted($drop);
    }
}
