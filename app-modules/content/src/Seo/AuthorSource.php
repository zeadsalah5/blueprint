<?php

declare(strict_types=1);

namespace Finishing\Content\Seo;

use Finishing\Content\Models\Author;
use Finishing\Seo\Contracts\SeoSource;

/** Authors with something published. The model decides, so this lists them all. */
final class AuthorSource implements SeoSource
{
    public function type(): string
    {
        return 'authors';
    }

    public function records(): iterable
    {
        foreach (Author::query()->where('is_active', true)->orderBy('id')->cursor() as $author) {
            yield $author;
        }
    }
}
