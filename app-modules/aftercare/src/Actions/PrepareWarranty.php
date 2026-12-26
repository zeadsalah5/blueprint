<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Actions;

use Finishing\Aftercare\Enums\AftercareNews;
use Finishing\Aftercare\Enums\AftercareProblem;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyItem;
use Finishing\Aftercare\Models\WarrantyTemplate;
use Finishing\Aftercare\Support\AftercareLog;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Core\Actions\Action;
use Finishing\Projects\Contracts\ProjectDirectory;
use Illuminate\Support\Facades\DB;

/**
 * Drafts a project's warranty for the office to look over. Asked twice, it drafts once.
 *
 * After a cancelled one it starts from what that said, so correcting a mistake
 * is not typing everything again.
 */
final class PrepareWarranty implements Action
{
    public function __construct(private readonly ProjectDirectory $projects) {}

    public function handle(int $projectId): Warranty
    {
        return DB::transaction(function () use ($projectId): Warranty {
            $standing = Warranty::query()->where('standing_for', $projectId)->first();

            if ($standing !== null) {
                return $standing;
            }

            $project = $this->projects->find($projectId);

            if ($project?->handedOverOn === null) {
                throw new AftercareRefused(AftercareProblem::NotHandedOver);
            }

            [$items, $terms] = self::source($projectId, $project->propertyType);

            $warranty = Warranty::query()->create([
                'project_id' => $project->id,
                'customer_id' => $project->customerId,
                'standing_for' => $project->id,
                'project_reference' => $project->reference,
                'status' => WarrantyStatus::Draft,
                'terms' => $terms,
            ]);

            foreach ($items as $sort => $item) {
                $warranty->items()->create([...$item, 'sort' => $sort]);
            }

            AftercareLog::record(AftercareNews::WarrantyPrepared, $warranty);

            return $warranty;
        });
    }

    /**
     * @return array{list<array{name: string, months: int}>, string|null}
     */
    private static function source(int $projectId, ?PropertyType $type): array
    {
        $last = Warranty::query()->where('project_id', $projectId)->with('items')->latest('id')->first();

        if ($last !== null) {
            return [array_values($last->items->map(static fn (WarrantyItem $item): array => ['name' => $item->name, 'months' => $item->months])->all()), $last->terms];
        }

        $template = ($type === null ? null : WarrantyTemplate::query()->where('property_type', $type)->latest('id')->first())
            ?? WarrantyTemplate::query()->whereNull('property_type')->latest('id')->first()
            ?? throw new AftercareRefused(AftercareProblem::NoTemplate);

        return [array_map(static fn (array $item): array => ['name' => $item['name'], 'months' => (int) $item['months']], $template->items), $template->terms];
    }
}
