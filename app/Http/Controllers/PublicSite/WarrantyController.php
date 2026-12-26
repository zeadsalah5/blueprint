<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyItem;
use Illuminate\Contracts\View\View;

/**
 * What the QR code on a certificate opens.
 *
 * Whoever holds the paper may open it, so it says whether the certificate is
 * genuine and what it covers, and nothing about whose home it is.
 */
class WarrantyController extends Controller
{
    public function __invoke(string $warranty): View
    {
        $found = Warranty::query()->where('ulid', $warranty)->where('status', '!=', WarrantyStatus::Draft)->with('items')->firstOrFail();
        $today = now('Africa/Cairo');

        return view('pages.warranty', [
            'warranty' => $found,
            'today' => $today,
            'state' => match (true) {
                $found->status === WarrantyStatus::Cancelled => 'cancelled',
                $found->items->contains(static fn (WarrantyItem $item): bool => $item->isCoveredOn($today)) => 'valid',
                default => 'ended',
            },
        ]);
    }
}
