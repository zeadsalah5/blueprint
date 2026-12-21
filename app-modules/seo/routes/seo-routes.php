<?php

declare(strict_types=1);

use Finishing\Seo\Http\Controllers\SeoFilesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| The crawler-facing files
|--------------------------------------------------------------------------
|
| Served from routes rather than written to disk. On shared hosting there is
| no long-running process to regenerate a file reliably, so a generated one
| can sit stale after a failed cron run — and a fresh deploy would have none
| at all until the first run. These are fetched rarely and cached for an
| hour, so the cost of answering them in PHP is close to nothing, and they
| are never wrong.
|
| Not localised: there is one robots.txt and one sitemap for the site, and
| the sitemap lists both languages of every URL itself.
*/

Route::get('robots.txt', [SeoFilesController::class, 'robots'])->name('seo.robots');
Route::get('llms.txt', [SeoFilesController::class, 'llms'])->name('seo.llms');
Route::get('sitemap.xml', [SeoFilesController::class, 'sitemapIndex'])->name('seo.sitemap');
Route::get('sitemap-{type}.xml', [SeoFilesController::class, 'sitemap'])
    // Hyphens included: a source's type may be compound, as `blog-categories`
    // is, and the index advertises that exact file name.
    ->where('type', '[a-z-]+')
    ->name('seo.sitemap.type');
