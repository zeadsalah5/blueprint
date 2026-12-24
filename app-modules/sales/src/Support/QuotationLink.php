<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Sales\Models\Quotation;
use Illuminate\Support\Facades\URL;

/**
 * The customer's private address for a quotation.
 *
 * The signature does not expire: the version does, and the page then says so
 * in words. A dead link would leave the customer with an error instead.
 */
final class QuotationLink
{
    public static function for(Quotation $quotation): string
    {
        return URL::signedRoute($quotation->locale.'.quotation', ['quotation' => $quotation->ulid]);
    }

    /** Opens a chat with the customer, the link already written in it. */
    public static function whatsapp(Quotation $quotation): string
    {
        $text = (string) __('quotation.wa', ['name' => $quotation->customer_name, 'url' => self::for($quotation)], $quotation->locale);

        // Stored as 01xxxxxxxxx; wa.me wants the country in front.
        return 'https://wa.me/20'.ltrim($quotation->customer_phone, '+0').'?text='.rawurlencode($text);
    }
}
