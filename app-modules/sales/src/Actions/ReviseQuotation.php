<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Data\QuotationItemDraft;
use Finishing\Sales\Data\QuotationOptionDraft;
use Finishing\Sales\Data\QuotationSectionDraft;
use Finishing\Sales\Data\QuotedUnit;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationVersion;
use Illuminate\Support\Facades\DB;

/**
 * Starts the next version from the last one sent.
 *
 * The customer keeps the version they have, and may still accept it, until
 * the new one is sent.
 */
final class ReviseQuotation implements Action
{
    public function handle(Quotation $quotation): QuotationVersion
    {
        return DB::transaction(static function () use ($quotation): QuotationVersion {
            $locked = Quotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isSigned()) {
                throw new QuotationRefused(QuotationProblem::AlreadySigned);
            }

            $last = $locked->sentVersion();

            if ($last === null || $locked->draft() !== null) {
                throw new QuotationRefused(QuotationProblem::HasDraft);
            }

            $draft = $locked->versions()->create([
                'number' => $last->number + 1,
                'note' => $last->note,
                'tax_rate' => $last->tax_rate,
                'subtotal' => $last->subtotal,
                'tax' => $last->tax,
                'total' => $last->total,
            ] + QuotedUnit::of($last)->columns());

            SaveQuotationDraft::write($draft, self::copy($last));

            activity()->performedOn($locked)->event('quotation.revised')
                ->withProperties(['reference' => $locked->reference, 'version' => $draft->number])
                ->log('نسخة جديدة من عرض السعر');

            return $draft;
        });
    }

    /**
     * @return array<int, QuotationSectionDraft>
     */
    private static function copy(QuotationVersion $version): array
    {
        $version->loadMissing('sections.items.options');
        $out = [];

        foreach ($version->sections as $section) {
            $items = [];

            foreach ($section->items as $item) {
                $options = [];

                foreach ($item->options as $option) {
                    $options[] = new QuotationOptionDraft($option->name, $option->unit_price, $option->material_id);
                }

                $items[] = new QuotationItemDraft(
                    $item->name, $item->unit, $item->quantity_milli, $options,
                    $item->service_id, $item->finishing_level_id, $item->level_name,
                );
            }

            $out[] = new QuotationSectionDraft($section->name, $items);
        }

        return $out;
    }
}
