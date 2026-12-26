<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Catalog\Data\AreaData;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Filament\Resources\AreaResource;
use Finishing\Catalog\Models\Area;
use Illuminate\Database\Eloquent\Model;

/**
 * A new area is always created inactive, whatever the form says: activating it
 * is a separate, logged decision taken with the «تفعيل» action (ADR 29).
 */
class CreateArea extends CreateRecord
{
    protected static string $resource = AreaResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $area = new Area;
        $area->fill(self::toData($data)->toAttributes());
        $area->is_active = false;
        $area->save();

        return $area;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toData(array $data): AreaData
    {
        /** @var array<string, string> $name */
        $name = is_array($data['name'] ?? null) ? $data['name'] : [];

        /** @var array<string, string>|null $intro */
        $intro = is_array($data['intro'] ?? null) ? $data['intro'] : null;

        /** @var array<string, string|null>|null $introHeading */
        $introHeading = is_array($data['intro_heading'] ?? null) ? $data['intro_heading'] : null;

        /** @var list<array<string, string|null>>|null $notes */
        $notes = is_array($data['notes'] ?? null) && $data['notes'] !== [] ? array_values($data['notes']) : null;

        $parentId = $data['parent_id'] ?? null;
        $latitude = $data['latitude'] ?? null;
        $longitude = $data['longitude'] ?? null;

        return new AreaData(
            name: $name,
            slug: (string) $data['slug'],
            level: AreaLevel::from((string) $data['level']),
            parentId: ($parentId === null || $parentId === '') ? null : (int) $parentId,
            intro: $intro,
            latitude: ($latitude === null || $latitude === '') ? null : (string) $latitude,
            longitude: ($longitude === null || $longitude === '') ? null : (string) $longitude,
            sort: (int) ($data['sort'] ?? 0),
            introHeading: $introHeading,
            notes: $notes,
        );
    }
}
