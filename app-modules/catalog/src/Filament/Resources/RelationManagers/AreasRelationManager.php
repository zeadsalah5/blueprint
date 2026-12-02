<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Catalog\Actions\ToggleAreaService;
use Finishing\Catalog\Data\AreaServiceData;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\AreaService;
use Finishing\Catalog\Models\Service;

/**
 * Where a service is offered: the `area_service` pivot, edited from the
 * service's own page.
 *
 * Attaching and switching both go through the ToggleAreaService Action, which
 * upserts on the (area_id, service_id) unique index, so a double click is
 * harmless. The pairing being active is not the same as a landing page
 * existing: `landing_page_id` is filled by the seo module in phase 04 once a
 * combination passes its uniqueness checks.
 */
class AreasRelationManager extends RelationManager
{
    protected static string $relationship = 'areas';

    protected static ?string $title = 'المناطق المتاحة';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('slug')
            ->columns([
                TextColumn::make('name')
                    ->label('المنطقة')
                    ->formatStateUsing(static fn (mixed $state, Area $record): string => $record->indentedName('ar'))
                    ->description(static fn (Area $record): string => $record->slug),

                TextColumn::make('level')
                    ->label('المستوى')
                    ->badge()
                    ->formatStateUsing(static fn (AreaLevel $state): string => $state->label()),

                IconColumn::make('is_active')
                    ->label('المنطقة مُفعَّلة')
                    ->boolean(),

                IconColumn::make('pivot.is_active')
                    ->label('الخدمة متاحة هنا')
                    ->boolean(),

                TextColumn::make('pivot.landing_page_id')
                    ->label('صفحة الهبوط')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('إضافة منطقة')
                    // Attach writes the pivot row; the Action then sets its
                    // flags and logs it, so the one upsert path is kept.
                    ->after(function (Area $record): void {
                        $this->pair($record, true);
                    }),
            ])
            ->recordActions([
                Action::make('toggle')
                    ->label(static fn (Area $record): string => self::isPaired($record) ? 'إيقاف' : 'تشغيل')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color(static fn (Area $record): string => self::isPaired($record) ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Area $record): void {
                        $this->pair($record, ! self::isPaired($record));
                    }),
                DetachAction::make()->label('إزالة'),
            ]);
    }

    private function pair(Area $area, bool $isActive): void
    {
        $service = $this->getOwnerRecord();

        if (! $service instanceof Service) {
            return;
        }

        app(ToggleAreaService::class)->handle(new AreaServiceData(
            areaId: $area->id,
            serviceId: $service->id,
            isActive: $isActive,
        ));
    }

    /**
     * Whether the service is currently switched on in this area.
     *
     * Read off the pivot the belongsToMany query already loaded, so the table
     * does not fire a query per row.
     */
    private static function isPaired(Area $area): bool
    {
        $pivot = $area->getRelationValue('pivot');

        return $pivot instanceof AreaService && $pivot->is_active;
    }
}
