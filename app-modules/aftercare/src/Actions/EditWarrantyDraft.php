<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyItem;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Core\Actions\Action;
use Illuminate\Support\Facades\DB;

final class EditWarrantyDraft implements Action
{
    /**
     * @param  list<array{name: string, months: int}>  $items
     */
    public function handle(Warranty $warranty, array $items, ?string $terms): void
    {
        DB::transaction(static function () use ($warranty, $items, $terms): void {
            $locked = Warranty::query()->whereKey($warranty->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== WarrantyStatus::Draft) {
                throw new AftercareRefused(AftercareProblem::NotAllowed);
            }

            $locked->update(['terms' => blank($terms) ? null : trim((string) $terms)]);
            $locked->items->each(static fn (WarrantyItem $item) => $item->delete());

            foreach ($items as $sort => $item) {
                $locked->items()->create(['name' => trim($item['name']), 'months' => $item['months'], 'sort' => $sort]);
            }

            AftercareLog::record(AftercareNews::WarrantyEdited, $locked, ['items' => $items]);
        });

        $warranty->refresh()->unsetRelation('items');
    }
}
