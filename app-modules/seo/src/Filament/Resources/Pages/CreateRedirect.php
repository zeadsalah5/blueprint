<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Seo\Filament\Resources\RedirectResource;
use Finishing\Seo\Models\Redirect;
use Illuminate\Database\Eloquent\Model;

class CreateRedirect extends CreateRecord
{
    protected static string $resource = RedirectResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        // A row made here was made by a person, whatever the form holds.
        $data['source'] = Redirect::SOURCE_MANUAL;

        return Redirect::query()->create($data);
    }
}
