<?php

declare(strict_types=1);

namespace Finishing\Content\Actions;

use Finishing\Catalog\Data\Site\Placeholder;
use Finishing\Content\Data\PageData;
use Finishing\Content\Models\Page;
use Finishing\Content\Support\ArticleBody;
use Finishing\Core\Actions\Action;
use Finishing\Core\Data\ImageData;

final class GetPage implements Action
{
    public function handle(Page $page, string $locale): PageData
    {
        $body = $page->body ?? [];

        return new PageData(
            title: (string) $page->getTranslation('title', $locale),
            excerpt: trim((string) $page->getTranslation('excerpt', $locale, false)) ?: null,
            // On legal text the date is part of the content.
            updatedOn: $page->key->isLegal()
                ? $page->updated_at?->timezone('Africa/Cairo')->translatedFormat('j F Y')
                : null,
            headings: ArticleBody::headings($body, $locale),
            blocks: ArticleBody::blocks($body),
            cover: new ImageData,
            placeholder: Placeholder::forSlug($page->key->value),
        );
    }
}
