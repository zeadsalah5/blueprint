<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources\Pages;

use Filament\Resources\Pages\ListRecords;
use Finishing\Content\Filament\Resources\PostCategoryResource;

class ListPostCategories extends ListRecords
{
    protected static string $resource = PostCategoryResource::class;
}
