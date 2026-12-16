<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Catalog\Actions\CreateService as CreateServiceAction;
use Finishing\Catalog\Data\ServiceData;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\ServiceCardVariant;
use Finishing\Catalog\Filament\Resources\ServiceResource;
use Illuminate\Database\Eloquent\Model;

/**
 * Creating goes through the CreateService Action, not Filament's own save.
 *
 * The page's one job is turning form state into the DTO; the transaction, the
 * draft default and the activity log all live in the Action (CLAUDE.md).
 */
class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateServiceAction::class)->handle(self::toData($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toData(array $data): ServiceData
    {
        /** @var array<string, string> $name */
        $name = is_array($data['name'] ?? null) ? $data['name'] : [];

        /** @var array<string, string>|null $summary */
        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : null;

        // Builder state is keyed by block uuid; the column stores a list.
        $body = is_array($data['body'] ?? null) ? array_values($data['body']) : null;

        $unit = $data['price_unit'] ?? null;
        $price = $data['starting_price'] ?? null;

        return new ServiceData(
            serviceCategoryId: (int) $data['service_category_id'],
            name: $name,
            slug: (string) $data['slug'],
            summary: $summary,
            body: $body,
            startingPrice: ($price === null || $price === '') ? null : (int) $price,
            priceUnit: is_string($unit) ? PriceUnit::from($unit) : null,
            cardVariant: ServiceCardVariant::tryFrom((string) ($data['card_variant'] ?? '')) ?? ServiceCardVariant::Standard,
            isFeatured: (bool) ($data['is_featured'] ?? false),
            sort: (int) ($data['sort'] ?? 0),
        );
    }
}
