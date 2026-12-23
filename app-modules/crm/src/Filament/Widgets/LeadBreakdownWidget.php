<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Filament\Resources\LeadResource;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Where the leads come from: by form, by service and by area.
 *
 * A table rather than three pie charts. The question a sales manager actually
 * asks is "which of these is worth more of our attention", which is a ranked
 * list — and a list says "4" where a chart says "a thin slice", which is the
 * difference between a figure somebody can act on and a shape.
 *
 * Grouped in SQL, ordered by count, and scoped through the resource's query so
 * an agent sees their own leads here too.
 *
 * One deliberate omission: no row is invented for a source, service or area
 * with no leads. An empty row reads as a measured zero when it is in fact
 * "nothing yet", and this platform's rules are explicit about not presenting
 * absence as data.
 */
class LeadBreakdownWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
        ]);
    }

    public function getTableRecordKey(mixed $record): string
    {
        return (string) ($record->getAttribute('grouping').':'.$record->getAttribute('label'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('من أين تأتي الطلبات')
            ->query(fn (): Builder => $this->breakdownQuery())
            ->columns([
                TextColumn::make('grouping')->label('التصنيف'),
                TextColumn::make('label')
                    ->label('القيمة')
                    // Source values are stored keys; a person reads the label.
                    ->formatStateUsing(static fn (string $state, mixed $record): string => $record->getAttribute('grouping') === 'المصدر'
                        ? (LeadSource::tryFrom($state)?->label() ?? $state)
                        : $state),
                TextColumn::make('total')->label('الطلبات')->alignEnd()->sortable(),
            ])
            ->defaultSort('total', 'desc')
            ->paginated([10, 25]);
    }

    /**
     * The three breakdowns as one result set.
     *
     * A union rather than three widgets, because the comparison across them is
     * the point: "facebook 12" beside "المعادي 9" is what tells a manager
     * where the next hour goes. Portable SQL only (ADR 25) — `union` and
     * `groupBy`, no window functions and no vendor-specific pivot.
     *
     * @return Builder<Lead>
     */
    private function breakdownQuery(): Builder
    {
        // Each group carries `min(leads.id)` as its id. Filament orders a
        // table by the model's qualified key as a tiebreaker, so without a
        // column of that name the whole widget died on `leads.id` not
        // existing — and the subquery is aliased `leads` for the same reason,
        // so a qualified reference still resolves.
        $bySource = LeadResource::getEloquentQuery()
            ->selectRaw("min(leads.id) as id, 'المصدر' as grouping, source as label, count(*) as total")
            ->groupBy('source');

        $byService = LeadResource::getEloquentQuery()
            ->join('services', 'services.id', '=', 'leads.service_id')
            ->selectRaw("min(leads.id) as id, 'الخدمة' as grouping, services.slug as label, count(*) as total")
            ->groupBy('services.slug');

        $byArea = LeadResource::getEloquentQuery()
            ->join('areas', 'areas.id', '=', 'leads.area_id')
            ->selectRaw("min(leads.id) as id, 'المنطقة' as grouping, areas.slug as label, count(*) as total")
            ->groupBy('areas.slug');

        // `withoutGlobalScopes` on the **outer** query only: its FROM is the
        // subquery, which has no `deleted_at`, so Lead's soft-delete scope
        // would look for a column that is not there. The three inner queries
        // come from the resource and keep their own scoping, which is what
        // actually excludes trashed leads.
        /** @var Builder<Lead> $query */
        $query = Lead::query()
            ->withoutGlobalScopes()
            ->fromSub(
                $bySource->toBase()->union($byService->toBase())->union($byArea->toBase()),
                'leads',
            )
            ->select('leads.*');

        return $query;
    }
}
