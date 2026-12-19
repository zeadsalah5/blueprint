<?php

declare(strict_types=1);

namespace Finishing\Seo\Contracts;

use Finishing\Core\Contracts\HasSeo;
use Finishing\Seo\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * A `HasSeo` record that also stores an editor's overrides.
 *
 * `HasSeo` lives in `core` and must not mention a `seo` model, so it cannot
 * promise this relation. This interface is the `seo` module's own half of
 * the pair, satisfied by `InteractsWithSeo`, and it is what lets
 * `BuildSeoData` read the overrides without a `method_exists` check.
 */
interface HasSeoMeta extends HasSeo
{
    /**
     * @return MorphOne<SeoMeta, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function seo(): MorphOne;

    /** The row, created on demand. */
    public function seoMeta(): SeoMeta;

    /**
     * The row if there is one, without creating it.
     *
     * The public site reads this on every request and most records have no
     * overrides, so it must not write a row just by being rendered.
     */
    public function seoMetaOrNull(): ?SeoMeta;
}
