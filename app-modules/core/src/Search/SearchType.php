<?php

declare(strict_types=1);

namespace Finishing\Core\Search;

/**
 * The kinds of thing the site search groups its results by.
 *
 * The four come from docs/design/pages-desktop-ar/Search.html, whose tab bar
 * is `all · services · projects · articles · areas`. A backed enum rather
 * than a string keeps a typo out of the index and gives the tabs their
 * labels from one place.
 */
enum SearchType: string
{
    case Service = 'service';
    case Project = 'project';
    case Article = 'article';
    case Area = 'area';

    /** The lang key for the tab and the result's type chip. */
    public function labelKey(): string
    {
        return 'search.type.'.$this->value;
    }
}
