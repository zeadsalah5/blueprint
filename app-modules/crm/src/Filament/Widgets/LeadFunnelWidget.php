<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\Resources\LeadResource;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The funnel: how many arrived, how many are live, how many were won or lost.
 *
 * Counted through `LeadResource::getEloquentQuery()` rather than the model, so
 * an agent's dashboard shows their own pipeline and a manager's shows the
 * company's — the same scoping as the list, from one place, so the two cannot
 * disagree about what "my leads" means.
 *
 * A conversion rate is shown only once something has closed. A percentage of
 * nothing is a number that looks like information, and "0%" on a new
 * installation reads as failure rather than as "no data yet".
 */
class LeadFunnelWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([
            StaffRole::SuperAdmin->value,
            StaffRole::Admin->value,
            StaffRole::SalesManager->value,
            StaffRole::SalesAgent->value,
        ]);
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $total = LeadResource::getEloquentQuery()->count();
        $open = LeadResource::getEloquentQuery()->whereIn('status', LeadStatus::openValues())->count();
        $won = LeadResource::getEloquentQuery()->where('status', LeadStatus::Won)->count();
        $lost = LeadResource::getEloquentQuery()->where('status', LeadStatus::Lost)->count();

        $closed = $won + $lost;

        $stats = [
            Stat::make('إجمالي الطلبات', (string) $total)
                ->description('كل الطلبات المسجلة')
                ->color('gray'),

            Stat::make('قيد المتابعة', (string) $open)
                ->description('لم تُغلق بعد')
                ->color('info'),

            Stat::make('تم التعاقد', (string) $won)
                ->color('success'),
        ];

        // Only once something has actually closed: a rate out of zero is not
        // a rate, and 0% would read as failure on a new installation.
        if ($closed > 0) {
            $stats[] = Stat::make('نسبة التعاقد', round($won / $closed * 100).'%')
                ->description("من {$closed} طلب مغلق")
                ->color($won >= $lost ? 'success' : 'warning');
        }

        return $stats;
    }
}
