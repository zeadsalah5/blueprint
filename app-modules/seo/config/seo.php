<?php

declare(strict_types=1);

return [
    /*
     * True on any deployment that must stay out of search results: the
     * preview site, a staging copy, a client review link.
     *
     * An environment switch rather than a database setting, because it is a
     * property of the deployment and not of the business - and because a
     * settings row travels with a production dump restored onto the preview,
     * which is exactly when you least want the preview to start advertising
     * itself.
     *
     * When true, every page sends noindex/nofollow and robots.txt disallows
     * everything, so there is one switch and no way for the two to disagree.
     */
    'block_indexing' => (bool) env('SEO_BLOCK_INDEXING', false),
];
