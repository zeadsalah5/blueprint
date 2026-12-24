<?php

declare(strict_types=1);

namespace Finishing\Pricing\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Finishing\Pricing\Filament\Resources\PriceRuleResource;

class ListPriceRules extends ListRecords
{
    protected static string $resource = PriceRuleResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [PriceRuleResource::createAction()];
    }
}
