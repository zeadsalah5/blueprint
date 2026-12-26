<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Data\QuotationSectionDraft;
use Finishing\Sales\Data\QuotedUnit;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Settings\SalesSettings;
use Illuminate\Support\Facades\DB;

/** Replaces what the open draft says. A sent version is never touched. */
final class SaveQuotationDraft implements Action
{
    public function __construct(
        private readonly CalculateQuotationTotal $totals,
        private readonly SalesSettings $settings,
    ) {}

    /**
     * @param  array<int, QuotationSectionDraft>  $sections
     */
    public function handle(Quotation $quotation, array $sections, ?string $email, ?string $note = null, ?QuotedUnit $unit = null): QuotationVersion
    {
        return DB::transaction(function () use ($quotation, $sections, $email, $note, $unit): QuotationVersion {
            Quotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();

            $draft = $quotation->draft() ?? throw new QuotationRefused(QuotationProblem::NoDraft);

            $email = trim((string) $email);
            $quotation->update(['customer_email' => $email === '' ? null : mb_strtolower($email)]);

            self::write($draft, $sections);

            $draft->fill(['note' => $note, 'tax_rate' => $this->settings->tax_rate] + ($unit?->columns() ?? []));
            $totals = $this->totals->handle($draft);
            $draft->fill(['subtotal' => $totals->subtotal, 'tax' => $totals->tax, 'total' => $totals->total])->save();

            return $draft;
        });
    }

    /**
     * @param  array<int, QuotationSectionDraft>  $sections
     */
    public static function write(QuotationVersion $draft, array $sections): void
    {
        $draft->sections()->delete();

        foreach (array_values($sections) as $s => $section) {
            $row = $draft->sections()->create(['name' => $section->name, 'sort' => $s]);

            foreach (array_values($section->items) as $i => $item) {
                $itemRow = $row->items()->create([
                    'service_id' => $item->serviceId,
                    'finishing_level_id' => $item->levelId,
                    'name' => $item->name,
                    'level_name' => $item->levelName,
                    'unit' => $item->unit,
                    'quantity_milli' => $item->quantityMilli,
                    'sort' => $i,
                ]);

                foreach (array_values($item->options) as $o => $option) {
                    $itemRow->options()->create([
                        'material_id' => $option->materialId,
                        'name' => $option->name,
                        'unit_price' => $option->unitPrice,
                        'sort' => $o,
                    ]);
                }
            }
        }

        $draft->unsetRelation('sections');
    }
}
