<?php

declare(strict_types=1);

namespace Finishing\Seo\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Seo\Filament\Resources\KeywordClusterResource;

class CreateKeywordCluster extends CreateRecord
{
    protected static string $resource = KeywordClusterResource::class;
}
