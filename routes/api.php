<?php

declare(strict_types=1);

use App\Http\Controllers\Api\TrackAuditWhatsappController;
use Illuminate\Support\Facades\Route;

/*
 * Stateless on purpose: `navigator.sendBeacon` cannot send a CSRF header, and
 * all this can do is set one flag on a row whose code the caller already has.
 */
Route::post('/quote-audits/{audit:audit_code}/track-whatsapp', TrackAuditWhatsappController::class)
    ->middleware('throttle:30,1')
    ->name('api.quote-audits.track-whatsapp');
