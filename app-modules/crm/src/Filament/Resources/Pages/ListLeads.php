<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\Resources\LeadResource;
use Illuminate\Database\Eloquent\Builder;

/**
 * The pipeline, as tabs by status.
 *
 * Tabs rather than a drag-and-drop kanban: the board's columns are the same
 * seven statuses, and a tab gives each one a shareable URL, a count, and a
 * table that can still be filtered and searched. Dragging a card looks better
 * in a demo and is worse on a phone, which is where an agent between site
 * visits actually reads this.
 *
 * Moving a lead is the status action on the row, which goes through
 * `ChangeLeadStatus` — so the reason a loss requires cannot be skipped by
 * dropping a card in a column.
 */
class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = [
            'open' => Tab::make('المفتوحة')
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->whereIn('status', LeadStatus::openValues()))
                ->badge(static fn (): int => LeadResource::getEloquentQuery()->whereIn('status', LeadStatus::openValues())->count()),
        ];

        foreach (LeadStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->label())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('status', $status))
                ->badge(static fn (): int => LeadResource::getEloquentQuery()->where('status', $status)->count())
                ->badgeColor($status->color());
        }

        $tabs['all'] = Tab::make('الكل');

        return $tabs;
    }
}
