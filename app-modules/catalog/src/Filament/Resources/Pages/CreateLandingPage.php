<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Catalog\Filament\Resources\LandingPageResource;
use Finishing\Catalog\Models\LandingPage;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * A new landing page is always a draft, whatever the form says.
 *
 * Publishing is a separate, logged decision that runs the gate — the same
 * rule services and areas follow (ADR 33, ADR 29).
 */
class CreateLandingPage extends CreateRecord
{
    protected static string $resource = LandingPageResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $page = new LandingPage;
        $page->fill($data);
        $page->status = PublishStatus::Draft;
        $page->published_at = null;
        $page->save();

        return $page;
    }
}
