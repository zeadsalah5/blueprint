<?php

declare(strict_types=1);

use App\Http\Controllers\MaintenancePhotoController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\ProjectPhotoController;
use App\Http\Controllers\PublicSite\AreaController;
use App\Http\Controllers\PublicSite\BlogController;
use App\Http\Controllers\PublicSite\CostAuditorController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\LandingPageController;
use App\Http\Controllers\PublicSite\LeadController;
use App\Http\Controllers\PublicSite\PageController;
use App\Http\Controllers\PublicSite\PriceIndexController;
use App\Http\Controllers\PublicSite\PricingController;
use App\Http\Controllers\PublicSite\ProjectController;
use App\Http\Controllers\PublicSite\QuotationController;
use App\Http\Controllers\PublicSite\QuoteController;
use App\Http\Controllers\PublicSite\SearchController;
use App\Http\Controllers\PublicSite\ServiceController;
use App\Http\Controllers\PublicSite\StopRemindersController;
use App\Http\Controllers\PublicSite\ThankYouController;
use App\Http\Controllers\PublicSite\WarrantyController;
use App\Http\Controllers\RealtimeController;
use App\Http\Controllers\TrackContactClickController;
use App\Http\Middleware\LogVisit;
use App\Http\Middleware\SetLocale;
use Finishing\Aftercare\Support\MaintenanceFiles;
use Finishing\Core\Support\Locales;
use Finishing\Projects\Support\PhotoFiles;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| The public site
|--------------------------------------------------------------------------
|
| The same routes are registered once per locale: Arabic at the root and
| English behind /en (ADR 2). Each group names its locale in the middleware,
| so the URL is the only thing that decides the language — no Accept-Language
| sniffing, no session, and therefore never two languages behind one URL.
|
| Route names are prefixed with the locale, which is what `lroute()` resolves,
| and what makes an hreflang alternate the same name in the other locale.
|
| Slugs are shared across locales (ADR 26), so /services/apartment-finishing
| and /en/services/apartment-finishing are the same record.
*/

$public = static function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');

    // Service x area. Declared after the service page so a two-segment path
    // can never shadow a one-segment one, and both slugs are the records'
    // own — this page has none of its own to drift out of step.
    Route::get('/services/{service}/{area}', LandingPageController::class)->name('landing.show');

    Route::get('/areas', [AreaController::class, 'index'])->name('areas.index');
    Route::get('/areas/{slug}', [AreaController::class, 'show'])->name('areas.show');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');

    // Before the article route, so /blog/category/guides is a category and
    // never an article whose slug happens to start with "category".
    Route::get('/blog/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

    // Each search is a full-text query, so it is worth capping.
    Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');

    // 404 until an editor publishes them.
    Route::get('/about', [PageController::class, 'about'])->name('about');
    Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
    Route::get('/terms', [PageController::class, 'terms'])->name('terms');

    Route::get('/contact', [PageController::class, 'contact'])->name('contact');
    Route::get('/authors/{slug}', [PageController::class, 'author'])->name('authors.show');

    // The quote wizard. A page of its own rather than a modal: it is the
    // most linked-to conversion surface on the site and needs a URL that can
    // be shared, bookmarked and measured.
    Route::get('/quote', QuoteController::class)->name('quote');

    // Both 404 until pricing is published from the panel (phase 07).
    Route::get('/prices', [PricingController::class, 'prices'])->name('prices');
    Route::get('/cost-calculator', [PricingController::class, 'calculator'])->name('calculator');

    // 404 until it is published and there are enough accepted offers.
    Route::get('/price-index', [PriceIndexController::class, 'show'])->name('price-index');
    // Inside other people's pages, so no session and no cookie.
    Route::get('/embed/price-index', [PriceIndexController::class, 'embed'])->withoutMiddleware(['web', LogVisit::class])->middleware('throttle:120,1')->name('price-index.embed');

    // Published on its own switch, separately from the two above.
    Route::get('/cost-auditor', CostAuditorController::class)->name('auditor');

    // The short forms post here. Throttled per IP: a quote form is the one
    // endpoint on the site worth hammering, and the honeypot only catches
    // bots that fill every field. Six a minute is far above what a person
    // filling a form by hand ever needs.
    Route::post('/leads', [LeadController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('leads.store');

    // Reached only from a signed redirect after a lead commits, so the
    // reference cannot be found by guessing a URL. `signed` rejects a
    // tampered or expired link before the controller runs.
    Route::get('/thank-you', ThankYouController::class)
        ->middleware('signed')
        ->name('thank-you');

    // One customer's quotation. The link they are sent is the only way in.
    Route::get('/q/{quotation}', QuotationController::class)
        ->withoutMiddleware(LogVisit::class)
        ->middleware(['signed', 'throttle:60,1'])
        ->name('quotation');

    // Printed on paper as a QR code: this address never changes.
    Route::get('/warranty/{warranty}', WarrantyController::class)->withoutMiddleware(LogVisit::class)->middleware('throttle:60,1')->name('warranty');

    Route::match(['get', 'post'], '/reminders/{customer}/stop', StopRemindersController::class)
        ->withoutMiddleware(LogVisit::class)
        ->middleware(['signed', 'throttle:20,1'])
        ->name('stop-reminders');
};

Route::post('/track/contact', TrackContactClickController::class)->middleware('throttle:30,1')->name('track.contact');

// Both guards are read by the channel's own rule, so there is no auth middleware.
Route::get('/live/{channel}', RealtimeController::class)->middleware('throttle:60,1')->name('live');

Route::get('/project-photo/{photo:ulid}/{size}', ProjectPhotoController::class)
    ->whereIn('size', PhotoFiles::SIZES)->name('project-photo');
Route::get('/payment-proof/{proof:ulid}', PaymentProofController::class)->name('payment-proof');
Route::get('/maintenance-photo/{photo:ulid}/{size}', MaintenancePhotoController::class)
    ->whereIn('size', MaintenanceFiles::SIZES)->name('maintenance-photo');

foreach (Locales::SUPPORTED as $locale) {
    Route::middleware([SetLocale::class.':'.$locale, LogVisit::class])
        ->prefix(Locales::prefix($locale))
        ->name($locale.'.')
        ->group($public);
}
