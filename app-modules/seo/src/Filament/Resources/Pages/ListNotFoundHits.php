<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Seo\Filament\Resources\NotFoundHitResource;

class ListNotFoundHits extends ListRecords
{
    protected static string $resource = NotFoundHitResource::class;
}
