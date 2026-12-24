<?php

declare(strict_types=1);

use App\Http\Controllers\Api\TrackAuditWhatsappController;
use App\Http\Controllers\Api\TrackQuotationTimeController;
use Illuminate\Support\Facades\Route;

/*
 * Stateless on purpose: `navigator.sendBeacon` cannot send a CSRF header, and
 * all this can do is set one flag on a row whose code the caller already has.
 */
Route::post('/quote-audits/{audit:audit_code}/track-whatsapp', TrackAuditWhatsappController::class)
    ->middleware('throttle:30,1')
    ->name('api.quote-audits.track-whatsapp');

// The same reasoning: it can only raise the seconds of a view whose ULID the page was given.
Route::post('/quotation-views/{view}/time', TrackQuotationTimeController::class)
    ->middleware('throttle:60,1')
    ->name('api.quotation-views.time');
