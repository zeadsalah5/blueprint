<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources\Pages;

use Filament\Resources\Pages\EditRecord;
use Finishing\Content\Filament\Resources\PostCategoryResource;

class EditPostCategory extends EditRecord
{
    protected static string $resource = PostCategoryResource::class;
}
