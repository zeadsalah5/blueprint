<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Sales\Models\Contract;

/**
 * One hash over everything the customer is shown: the text, the items with the
 * materials chosen, the payments and the total. Recomputed from the rows when
 * they sign, so a row changed behind the application's back stops the signing.
 */
final class ContractFingerprint
{
    public static function of(Contract $contract): string
    {
        $contract->loadMissing(['milestones', 'version.sections.items.options', 'response']);
        $choices = $contract->response->choiceMap();
        $items = [];

        foreach ($contract->version->sections as $section) {
            foreach ($section->items as $item) {
                $option = $item->options->firstWhere('ulid', $choices[$item->ulid] ?? '');
                $items[] = [$section->name, $item->name, $item->level_name, $item->unit->value, $item->quantity_milli, $option?->name, $option?->unit_price];
            }
        }

        return hash('sha256', json_encode([
            'reference' => $contract->reference,
            'customer' => [$contract->customer_name, $contract->customer_phone, $contract->customer_email],
            'body' => $contract->body,
            'items' => $items,
            'tax_rate' => $contract->version->tax_rate,
            'total' => $contract->total,
            'milestones' => $contract->milestones->map(static fn ($row): array => [$row->name, $row->percent, $row->amount])->all(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
}
