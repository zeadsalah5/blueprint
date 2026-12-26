<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Support\QrImage;
use Finishing\Core\Actions\Action;
use Finishing\Core\Contracts\PdfRenderer;

/** The certificate, always in Arabic. A draft has no QR code, and says it is a draft. */
final class RenderWarrantyPdf implements Action
{
    public function __construct(private readonly PdfRenderer $pdf) {}

    public function handle(Warranty $warranty): string
    {
        $previous = app()->getLocale();
        app()->setLocale('ar');

        try {
            return $this->pdf->render('pdf.warranty', [
                'warranty' => $warranty->loadMissing('items'),
                'qr' => $warranty->status === WarrantyStatus::Draft ? null : 'data:image/png;base64,'.base64_encode(QrImage::png($warranty->verificationUrl())),
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function fileName(Warranty $warranty): string
    {
        return strtolower($warranty->reference ?? 'warranty-draft').'.pdf';
    }
}
