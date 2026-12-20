<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources\Pages;

use Filament\Resources\Pages\EditRecord;
use Finishing\Content\Filament\Resources\AuthorResource;

class EditAuthor extends EditRecord
{
    protected static string $resource = AuthorResource::class;
}
