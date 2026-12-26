<?php

declare(strict_types=1);

use Finishing\Aftercare\Events\AftercareChanged;
use Finishing\Core\Events\ContentPublished;
use Finishing\Crm\Events\LeadReceived;
use Finishing\Projects\Events\ChangeOrderAnswered;
use Finishing\Projects\Events\ChangeOrderProposed;
use Finishing\Projects\Events\MessagePosted;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Events\ProjectChanged;
use Finishing\Projects\Events\ProjectHandedOver;
use Finishing\Sales\Events\ContractExtended;
use Finishing\Sales\Events\ContractSigned;
use Finishing\Sales\Events\QuotationAnswered;
use Finishing\Sales\Events\QuotationSent;
use Illuminate\Support\Facades\Event;
use Spatie\LaravelSettings\Events\SavingSettings;

/** Registered by a provider and found by discovery too, a listener runs twice: two emails, two jobs. */
it('runs each listener once', function (string $event, int $listeners): void {
    expect(Event::getRawListeners()[$event] ?? [])->toHaveCount($listeners);
})->with([
    [ContentPublished::class, 2],
    [LeadReceived::class, 3],
    [QuotationSent::class, 1],
    [QuotationAnswered::class, 1],
    [ContractSigned::class, 2],
    [ContractExtended::class, 1],
    [PaymentChanged::class, 1],
    [SavingSettings::class, 2],
    [ProjectChanged::class, 1],
    [ProjectHandedOver::class, 1],
    [AftercareChanged::class, 2],
    [MessagePosted::class, 1],
    [ChangeOrderProposed::class, 1],
    [ChangeOrderAnswered::class, 1],
]);
