<?php

declare(strict_types=1);

namespace Finishing\Sales\Tests;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Finishing\Sales\Actions\CreateQuotation;
use Finishing\Sales\Actions\SaveQuotationDraft;
use Finishing\Sales\Actions\SendQuotation;
use Finishing\Sales\Data\QuotationItemDraft;
use Finishing\Sales\Data\QuotationOptionDraft;
use Finishing\Sales\Data\QuotationSectionDraft;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Support\QuotationVisibility;
use Laravel\Pennant\Feature;

/** Quotations as sales would make them, built through the Actions. */
final class Support
{
    /**
     * Reception: 20.5 m2 of flooring at 300 EGP, or marble at 1,250.50.
     * Bathroom: one mixer at 4,000.
     *
     * @return array<int, QuotationSectionDraft>
     */
    public static function sections(): array
    {
        return [
            new QuotationSectionDraft('الريسبشن', [
                new QuotationItemDraft('أرضيات', PriceUnit::SquareMetre, 20_500, [
                    new QuotationOptionDraft('بورسلين', 30_000),
                    new QuotationOptionDraft('رخام', 125_050),
                ]),
            ]),
            new QuotationSectionDraft('الحمام', [
                new QuotationItemDraft('خلاط', PriceUnit::Piece, 1_000, [new QuotationOptionDraft('خلاط حوض', 400_000)]),
            ]),
        ];
    }

    public static function draft(?string $email = 'client@example.test', ?Lead $lead = null): Quotation
    {
        $lead ??= Lead::factory()->status(LeadStatus::VisitBooked)->create();
        $quotation = app(CreateQuotation::class)->handle($lead->id);
        app(SaveQuotationDraft::class)->handle($quotation, self::sections(), $email);

        return $quotation->refresh();
    }

    public static function sent(?Lead $lead = null): Quotation
    {
        self::publish();
        $quotation = self::draft(lead: $lead);
        app(SendQuotation::class)->handle($quotation);

        return $quotation->refresh();
    }

    public static function publish(): void
    {
        app(SalesSettings::class)->fill([
            'contract_body' => 'عقد {رقم_العقد} بين {اسم_الشركة} و{اسم_العميل} بإجمالي {الإجمالي}.',
            'milestones' => [['name' => 'عند التعاقد', 'percent' => 3_333], ['name' => 'منتصف التنفيذ', 'percent' => 3_333], ['name' => 'عند التسليم', 'percent' => 3_334]],
        ])->save();
        Feature::for(null)->activate(QuotationVisibility::FEATURE);
    }

    /** What the page's canvas sends: a transparent PNG with a line across it. */
    public static function drawing(bool $blank = false): string
    {
        $image = imagecreatetruecolor(600, 200);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 0, 0, 0, 127));

        if (! $blank) {
            imagesetthickness($image, 4);
            imageline($image, 40, 150, 560, 50, (int) imagecolorallocate($image, 20, 30, 28));
        }

        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }
}
